<?php

namespace App\Http\Controllers\Api;

use App\Auth\AccountLogin;
use App\Auth\MegaSyariah\AuthService;
use App\Auth\MegaSyariah\BankLogin;
use App\Auth\SignInFailed;
use App\Home\HomeParts;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Images\InvalidImage;
use App\Keycloak\KeycloakException;
use App\Keycloak\Oidc;
use App\Models\Religion;
use App\Services\UserDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Info yang dibutuhkan aplikasi mobile untuk login ke Keycloak. `login` says which ways in the login screen
     * offers, as set at deploy: the username/password form, the bank's portal in the browser, or both.
     */
    public function config(Oidc $oidc, AuthService $bank): JsonResponse
    {
        $portal = collect(config('keycloak.identity_providers'))->firstWhere('alias', 'megasyariah');

        return response()->json([
            'issuer' => $oidc->issuer(),
            'client_id' => 'mizan-mobile',
            'providers' => config('keycloak.identity_providers'),
            'login' => [
                'password' => (bool) config('keycloak.login.password') || $bank->enabled(),
                'portal' => config('keycloak.login.portal') ? $portal : null,
                // With the bank's auth-service the form goes to POST /api/auth/bank-login and asks what its
                // login version needs; without it, straight to Keycloak with username and password
                'form' => $bank->enabled()
                    ? [
                        'via' => 'bank', 'password' => $bank->needsPassword(), 'code' => $bank->needsCode(),
                        // The board of directors and outsource staff type the Mizan username and password an admin
                        // gave them in the same form, so it asks for a password too, also where the bank needs only the code
                        'accounts' => AccountLogin::any(),
                    ]
                    : ['via' => 'keycloak', 'password' => true, 'code' => false],
            ],
        ]);
    }

    /**
     * The app's sign-in form. A board member or outsource staff whose username (or email) Mizan has signs in
     * with the password an admin gave them; everyone else, also someone else whose username Mizan has, through
     * the bank's credentials (NIP, LDAP password and/or authenticator code, per MEGASYARIAH_AUTH_VERSION).
     * Answers with Mizan's own tokens, like Keycloak's token endpoint.
     */
    public function bankLogin(Request $request, AuthService $bank, BankLogin $login, AccountLogin $accounts): JsonResponse
    {
        abort_unless($bank->enabled(), 404);
        $username = $request->validate(['username' => ['required', 'string', 'max:255']])['username'];

        try {
            if (AccountLogin::find($username)) {
                $data = $request->validate(['password' => ['required', 'string', 'max:200']]);

                return response()->json($accounts->signIn($username, $data['password']));
            }
            $data = $request->validate([
                'username' => ['max:50'],
                'password' => [$bank->needsPassword() ? 'required' : 'nullable', 'string', 'max:200'],
                'code' => [$bank->needsCode() ? 'required' : 'nullable', 'string', 'max:12'],
            ]);

            return response()->json($login->signIn($username, $data['password'] ?? null, $data['code'] ?? null));
        } catch (SignInFailed $e) {
            return $this->signInFailed($e);
        }
    }

    /**
     * Sign-in for the board of directors and outsource staff with the username and password an admin set in
     * Mizan. Answers like Keycloak's token endpoint. Only where the app's direct grant is on (setup.sh), as for
     * the bank's.
     */
    public function accountLogin(Request $request, AuthService $bank, AccountLogin $login): JsonResponse
    {
        abort_unless($bank->enabled() || config('keycloak.login.password'), 404);
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        try {
            return response()->json($login->signIn($data['username'], $data['password']));
        } catch (SignInFailed $e) {
            return $this->signInFailed($e);
        }
    }

    private function signInFailed(SignInFailed $e): JsonResponse
    {
        return response()->json([
            'type' => 'about:blank',
            'title' => 'Sign-in failed',
            'status' => $e->status,
            'detail' => $e->getMessage(),
            'code' => $e->reason,
        ], $e->status, ['Content-Type' => 'application/problem+json']);
    }

    /** Always 200, also right after a first Google sign-in made the account. */
    public function me(Request $request): JsonResponse
    {
        return (new UserResource($request->user()->load(['branch', 'religion'])))->response()->setStatusCode(200);
    }

    /** Religions the user can pick from. */
    public function religions(): JsonResponse
    {
        return response()->json([
            'data' => Religion::where('is_active', true)->ordered()->get()->map->toApi(),
        ]);
    }

    /** Sets the user's own religion. */
    public function changeReligion(Request $request, UserDirectory $directory): UserResource|JsonResponse
    {
        $data = $request->validate([
            'religion_id' => ['required', 'integer', Rule::exists('religions', 'id')->where('is_active', true)],
        ]);

        try {
            $user = $directory->changeReligion($request->user(), Religion::findOrFail($data['religion_id']));
        } catch (KeycloakException $e) {
            report($e);

            return $this->keycloakUnavailable('Could not save your religion right now. Please try again.');
        }

        return new UserResource($user->load(['branch', 'religion']));
    }

    /** The order of the parts on Home and which ones to hide. */
    public function changeHome(Request $request): UserResource
    {
        $data = $request->validate([
            'order' => ['present', 'array'],
            'order.*' => ['string'],
            'hidden' => ['present', 'array'],
            'hidden.*' => ['string'],
        ]);
        HomeParts::save($request->user(), $data['order'], $data['hidden']);

        return new UserResource($request->user()->load(['branch', 'religion']));
    }

    /** The user's own profile photo, redrawn by the server before it is saved. */
    public function changePhoto(Request $request, UserDirectory $directory): UserResource|JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'max:'.config('images.max_kb'), 'mimetypes:image/jpeg,image/png,image/webp'],
        ]);

        try {
            $user = $directory->changePhoto($request->user(), $request->file('photo'));
        } catch (InvalidImage $e) {
            throw ValidationException::withMessages(['photo' => $e->getMessage()]);
        } catch (KeycloakException $e) {
            report($e);

            return $this->keycloakUnavailable('Could not save your photo right now. Please try again.');
        }

        return new UserResource($user->load(['branch', 'religion']));
    }

    private function keycloakUnavailable(string $detail): JsonResponse
    {
        return response()->json([
            'type' => 'about:blank',
            'title' => 'Service Unavailable',
            'status' => 503,
            'detail' => $detail,
            'code' => 'keycloak_unavailable',
        ], 503, ['Content-Type' => 'application/problem+json']);
    }
}
