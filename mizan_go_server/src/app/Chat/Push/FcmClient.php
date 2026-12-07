<?php

namespace App\Chat\Push;

use Firebase\JWT\JWT;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Firebase Cloud Messaging HTTP v1, signed with the service account. No Firebase SDK needed.
 */
class FcmClient
{
    private ?array $account = null;

    public function __construct(private ?string $credentialsPath) {}

    public function enabled(): bool
    {
        return filled($this->credentialsPath) && is_readable($this->credentialsPath);
    }

    /**
     * Sends one notification to many devices.
     *
     * @param  string[]  $tokens
     * @param  array<string, string>  $data
     * @return string[] tokens Firebase no longer knows (app removed or token expired)
     */
    public function send(array $tokens, string $title, string $body, array $data): array
    {
        $group = $data['conversation_id'] ?? null;

        return $this->sendEach(array_map(
            // Arrow functions only capture variables written out, not names given to compact()
            fn (string $token) => ['token' => $token, 'title' => $title, 'body' => $body, 'data' => $data, 'channel' => 'chat', 'group' => $group],
            $tokens,
        ));
    }

    /**
     * Sends a different notification to each device.
     *
     * A message with `expires_at` (unix time) is dropped by Firebase and Apple for a phone that is off or offline until
     * then, so it never rings late; one already past is not sent at all.
     *
     * @param  list<array{token: string, title: string, body: string, data: array<string, string>, channel?: string, group?: string|null, expires_at?: int}>  $messages
     * @return string[] tokens Firebase no longer knows (app removed or token expired)
     */
    public function sendEach(array $messages): array
    {
        $now = time();
        $messages = array_values(array_filter($messages, fn (array $m) => ! isset($m['expires_at']) || $m['expires_at'] > $now));
        if (! $this->enabled() || $messages === []) {
            return [];
        }

        $account = $this->account();
        $url = "https://fcm.googleapis.com/v1/projects/{$account['project_id']}/messages:send";
        $accessToken = $this->accessToken();

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (array $m) => $pool->as($m['token'])->withToken($accessToken)->timeout(10)->post($url, [
                'message' => [
                    'token' => $m['token'],
                    'notification' => ['title' => $m['title'], 'body' => $m['body']],
                    'data' => $m['data'],
                    'android' => array_filter([
                        'priority' => 'high',
                        'ttl' => isset($m['expires_at']) ? max(0, $m['expires_at'] - $now).'s' : null,
                        'notification' => array_filter(['channel_id' => $m['channel'] ?? 'general', 'sound' => 'mizan', 'tag' => $m['group'] ?? null]),
                    ], fn ($v) => $v !== null),
                    'apns' => array_filter([
                        'headers' => isset($m['expires_at']) ? ['apns-expiration' => (string) $m['expires_at']] : null,
                        'payload' => ['aps' => array_filter(['sound' => 'mizan.caf', 'thread-id' => $m['group'] ?? null])],
                    ], fn ($v) => $v !== null),
                ],
            ]),
            $messages,
        ));

        $dead = [];
        foreach ($responses as $token => $response) {
            if (! $response instanceof Response) {
                Log::warning('FCM request failed', ['error' => $response instanceof \Throwable ? $response->getMessage() : 'unknown']);

                continue;
            }
            if ($response->successful()) {
                continue;
            }
            $code = $response->json('error.details.0.errorCode') ?? $response->json('error.status');
            if ($response->status() === 404 || in_array($code, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                $dead[] = $token;
            } else {
                Log::warning('FCM send failed', ['status' => $response->status(), 'code' => $code]);
            }
        }

        return $dead;
    }

    private function accessToken(): string
    {
        return Cache::remember('chat.fcm.access_token', now()->addMinutes(50), function () {
            $account = $this->account();
            $now = time();
            $assertion = JWT::encode([
                'iss' => $account['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $account['token_uri'],
                'iat' => $now,
                'exp' => $now + 3600,
            ], $account['private_key'], 'RS256');

            $response = Http::asForm()->timeout(10)->post($account['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);
            if (! $response->successful()) {
                throw new RuntimeException('FCM token request failed: HTTP '.$response->status());
            }

            return $response->json('access_token');
        });
    }

    private function account(): array
    {
        if ($this->account === null) {
            $json = json_decode((string) file_get_contents($this->credentialsPath), true);
            if (! is_array($json) || empty($json['project_id']) || empty($json['private_key']) || empty($json['client_email'])) {
                throw new RuntimeException('Firebase service account file is not valid.');
            }
            $json['token_uri'] ??= 'https://oauth2.googleapis.com/token';
            $this->account = $json;
        }

        return $this->account;
    }
}
