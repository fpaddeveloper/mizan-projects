<?php

namespace App\Auth\MegaSyariah;

use App\Auth\SignInFailed;
use App\Employees\Names;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * The bank's auth-service (API Specification Auth-Service v1.5). Mizan only uses it to check who someone is:
 * login, take the NIP and name, and release the bank's token right away. Mizan's own session comes after.
 */
class AuthService
{
    public function enabled(): bool
    {
        if ($this->mocked()) {
            return true;
        }
        $c = config('megasyariah.auth');

        return filled($c['url']) && filled($c['client_id']) && filled($c['client_secret']);
    }

    /** v1, v2 or v3, as set at deploy. */
    public function version(): string
    {
        return config('megasyariah.auth.version');
    }

    public function needsPassword(): bool
    {
        return $this->version() !== 'v3';
    }

    public function needsCode(): bool
    {
        return $this->version() !== 'v1';
    }

    /**
     * @return array{username: string, name: string, roles: list<string>}
     *
     * @throws SignInFailed
     */
    public function login(string $username, ?string $password, ?string $code): array
    {
        // The LDAP username is the NIP without dots; people may type it as it is on their card
        $username = (string) Names::nip($username);
        if ($this->mocked()) {
            return app(MockAuthService::class)->login($username, $password, $code, $this->version());
        }

        $body = ['username' => $username];
        if ($this->needsPassword()) {
            $body['password'] = (string) $password;
        }
        if ($this->needsCode()) {
            $body['secure_token'] = (string) $code;
        }

        try {
            $response = $this->http()
                ->withHeaders(['check-role' => config('megasyariah.auth.check_role') ? 'true' : 'false'])
                ->post('/auth/'.$this->version().'/login', $body);
        } catch (ConnectionException $e) {
            report($e);
            throw new SignInFailed(SignInFailed::UNAVAILABLE, 'The Mega Syariah sign-in service cannot be reached. Please try again.', 503);
        }

        $data = $response->json('data');
        if ($response->successful() && $response->json('code') === '00' && is_array($data) && filled($data['username'] ?? null)) {
            $this->release($data['access_token'] ?? null);

            return [
                'username' => (string) $data['username'],
                'name' => trim((string) ($data['name'] ?? '')),
                'roles' => array_values(array_map('strval', (array) ($data['roles'] ?? []))),
            ];
        }

        throw $this->failure($response);
    }

    /** Mizan keeps its own session, so the bank's token is given back at once (POST /auth/v1/logout). */
    private function release(?string $token): void
    {
        if (blank($token)) {
            return;
        }
        rescue(fn () => $this->http()->withToken($token)->post('/auth/v1/logout'), report: false);
    }

    /** The spec's response codes: 423 locked, 401/400 wrong NIP, password or code, 5xx the bank's own trouble. */
    private function failure(Response $response): SignInFailed
    {
        $message = (string) $response->json('message');

        return match (true) {
            $response->status() === 423 => new SignInFailed(SignInFailed::LOCKED, 'Too many wrong tries: this account is locked for 30 minutes.', 423),
            Str::contains($message, 'secure code', true) => new SignInFailed(SignInFailed::WRONG_CODE, 'The code is wrong or has expired.'),
            Str::contains($message, 'not registered for client', true) || Str::contains($message, 'has no role', true) => new SignInFailed(SignInFailed::NO_ACCESS, 'This account has no access to MIZAN yet. Please contact IT.', 403),
            $response->serverError() => $this->unavailable($response),
            default => new SignInFailed(SignInFailed::WRONG_CREDENTIALS, 'The NIP or password is wrong.'),
        };
    }

    private function unavailable(Response $response): SignInFailed
    {
        report(new RuntimeException('Mega Syariah auth-service failed (HTTP '.$response->status().'): '.mb_substr($response->body(), 0, 300)));

        return new SignInFailed(SignInFailed::UNAVAILABLE, 'The Mega Syariah sign-in service cannot be reached. Please try again.', 503);
    }

    private function http(): PendingRequest
    {
        $c = config('megasyariah.auth');

        return Http::baseUrl($c['url'])
            ->acceptJson()
            ->asJson()
            ->timeout($c['timeout'])
            ->withHeaders(array_filter([
                'ApiKey' => $c['api_key'],
                'request-id' => (string) Str::uuid(),
                'client-id' => $c['client_id'],
                'client-secret' => $c['client_secret'],
            ]));
    }

    private function mocked(): bool
    {
        try {
            return config('megasyariah.auth.mock') && app()->environment('local', 'testing');
        } catch (Throwable) {
            return false;
        }
    }
}
