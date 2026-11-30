<?php

namespace App\Http\Controllers\Auth;

use App\Activity\ActivityEvent;
use App\Http\Controllers\Controller;
use App\Keycloak\KeycloakException;
use App\Keycloak\Oidc;
use App\LoginScreen\AdminLoginLook;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\LoginRejected;
use App\Services\LoginSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KeycloakLoginController extends Controller
{
    /** Google is how people sign up in the app; the admin console is for accounts an admin made */
    private const NOT_FOR_ADMINS = ['google'];

    public function __construct(private Oidc $oidc) {}

    public function show(AdminLoginLook $look): View
    {
        return view('auth.login', ['providers' => $this->providers(), 'look' => $look->at(now())]);
    }

    public function redirect(Request $request): RedirectResponse
    {
        $aliases = array_column($this->providers(), 'alias');
        $idp = in_array($request->query('idp'), $aliases, true) ? $request->query('idp') : null;

        $state = Oidc::randomString();
        $nonce = Oidc::randomString();
        $verifier = Oidc::randomString(48);

        $request->session()->put('oidc', compact('state', 'nonce', 'verifier'));

        return redirect()->away($this->oidc->authorizationUrl(route('auth.callback'), $state, $nonce, $verifier, $idp));
    }

    /** @return list<array{alias: string, name: string}> */
    private function providers(): array
    {
        return array_values(array_filter(config('keycloak.identity_providers'), fn ($p) => ! in_array($p['alias'], self::NOT_FOR_ADMINS, true)));
    }

    public function callback(Request $request, LoginSync $sync): RedirectResponse
    {
        $saved = $request->session()->pull('oidc');

        if (! $saved || ! hash_equals($saved['state'], (string) $request->query('state'))) {
            return $this->fail('Your sign-in session expired. Please try again.');
        }
        if ($request->filled('error')) {
            return $this->fail('Sign-in was cancelled or failed.');
        }

        $claims = null;
        try {
            $tokens = $this->oidc->exchangeCode((string) $request->query('code'), route('auth.callback'), $saved['verifier']);
            $claims = $this->oidc->verifyIdToken($tokens['id_token'], $saved['nonce']);
            // Keycloak's own page still offers Google; turned away before it could open a sign-up
            if (in_array($claims['identity_provider'] ?? null, self::NOT_FOR_ADMINS, true)) {
                throw new LoginRejected('Google sign-in is not available for the admin console.');
            }
            $user = $sync->sync($claims);
        } catch (LoginRejected $e) {
            $this->recordRefused($request, $claims, $e->getMessage());

            return $this->logoutFromKeycloak($request, $tokens['id_token'] ?? null, $e->getMessage());
        } catch (KeycloakException $e) {
            report($e);

            return $this->fail('Sign-in failed. Please try again.');
        }

        if (! $user->role->canAccessAdmin()) {
            $this->recordRefused($request, $claims, 'No access to the admin console');

            return $this->logoutFromKeycloak($request, $tokens['id_token'], 'Your account does not have access to the admin console.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('oidc_id_token', $tokens['id_token']);
        ActivityLog::record(ActivityEvent::Login, $user, $request, ['channel' => 'mizan-admin']);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $idToken = $request->session()->get('oidc_id_token');
        if ($request->user()) {
            ActivityLog::record(ActivityEvent::Logout, $request->user(), $request, ['channel' => 'mizan-admin']);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away($this->oidc->logoutUrl($idToken, route('login')));
    }

    private function recordRefused(Request $request, ?array $claims, string $reason): void
    {
        $email = isset($claims['email']) ? mb_strtolower($claims['email']) : null;
        $user = $claims ? User::where('keycloak_id', $claims['sub'])->orWhere('email', $email)->first() : null;

        ActivityLog::record(ActivityEvent::LoginRejected, $user, $request, [
            'channel' => 'mizan-admin',
            'subject' => $email,
            'details' => ['reason' => $reason],
        ]);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }

    // Sesi di Keycloak juga diakhiri, supaya user bisa memilih akun lain
    private function logoutFromKeycloak(Request $request, ?string $idToken, string $message): RedirectResponse
    {
        $request->session()->flash('error', $message);

        return redirect()->away($this->oidc->logoutUrl($idToken, route('login')));
    }
}
