<?php

namespace App\Services;

use App\Employees\Names;
use App\Enums\Role;
use App\Enums\SignupStatus;
use App\Keycloak\AdminApi;
use App\Keycloak\KeycloakException;
use App\Models\Branch;
use App\Models\Religion;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mencocokkan token Keycloak dengan user lokal saat login, lalu memperbarui datanya.
 */
class LoginSync
{
    /** The identity provider alias of the bank's portal in Keycloak (docker/keycloak/scripts/setup.sh) */
    private const BANK_PORTAL = 'megasyariah';

    public function __construct(private AdminApi $keycloak, private UserDirectory $directory) {}

    /**
     * @throws LoginRejected
     */
    public function sync(array $claims): User
    {
        $user = User::where('keycloak_id', $claims['sub'])->first()
            ?? (isset($claims['email']) ? User::where('email', mb_strtolower($claims['email']))->first() : null);
        $fromBank = ($claims['identity_provider'] ?? null) === self::BANK_PORTAL;

        if (! $user) {
            $employee = $this->employeeByUsername($claims);
            if ($employee) {
                return $this->link($employee, $claims);
            }
            // The bank's portal makes a Keycloak user for every employee of the bank, not only Mizan's
            if ($fromBank) {
                throw new LoginRejected('Your NIP is not in MIZAN\'s employee data yet. Please contact an admin.');
            }
            // Otherwise Keycloak made the user for a Google sign-in, so this is someone signing up:
            // they get a locked account to fill in
            if (empty($claims['email'])) {
                throw new LoginRejected('Your account is not registered in MIZAN. Please contact an admin.');
            }

            return $this->signUp($claims);
        }
        if (! $user->is_active) {
            throw new LoginRejected('Your account is deactivated. Please contact an admin.');
        }

        // Until approved, the profile they sent is the truth; the token may still be older than it
        if ($user->isLocked()) {
            $user->forceFill(['keycloak_id' => $claims['sub'], 'last_login_at' => now()])->save();

            return $user;
        }

        $user->fill([
            'keycloak_id' => $claims['sub'],
            'name' => trim(($claims['given_name'] ?? '').' '.($claims['family_name'] ?? '')) ?: $user->name,
            'email' => mb_strtolower($claims['email'] ?? $user->email),
            'nip' => Names::nip($claims['nip'] ?? null),
            'job_title' => $claims['job_title'] ?? null,
            'marketing_name' => $claims['marketing_name'] ?? null,
            'division' => $claims['division'] ?? null,
            'role' => Role::highestOf($claims['mizan_roles'] ?? []),
            'last_login_at' => now(),
        ]);

        if (array_key_exists('branch', $claims)) {
            $user->branch_id = Branch::where('code', $claims['branch'])->value('id');
        }
        // Kept as is when Keycloak has none or a name Mizan doesn't know, so people aren't asked again
        if (filled($claims['religion'] ?? null)) {
            $user->religion_id = Religion::whereRaw('lower(name) = ?', [mb_strtolower($claims['religion'])])->value('id') ?? $user->religion_id;
        }
        // Area always follows the branch (Keycloak keeps a copy for other services)
        $user->area = $user->branch_id ? Branch::with('area')->find($user->branch_id)?->area?->name : null;

        if (! $user->avatar_path && ! empty($claims['idp_picture'])) {
            $this->importAvatar($user, $claims['idp_picture']);
        }

        $user->save();

        return $user;
    }

    /**
     * The employee whose NIP is the Keycloak username: the bank's portal names the users it makes after the
     * NIP. Only an admin or the bank set a username, unlike the `nip` attribute, which holds whatever NIP
     * someone signing up typed until an admin approves them, so that claim never finds anyone.
     */
    private function employeeByUsername(array $claims): ?User
    {
        $username = (string) ($claims['preferred_username'] ?? '');
        if (str_contains($username, '@')) {
            return null;
        }

        return User::employeeWithNip($username);
    }

    /**
     * @throws LoginRejected
     */
    private function link(User $employee, array $claims): User
    {
        if (! $employee->is_active) {
            throw new LoginRejected('Your account is deactivated. Please contact an admin.');
        }
        // Their NIP already signs in with another Keycloak user; taking it over is for an admin to decide
        if ($employee->keycloak_id !== null) {
            throw new LoginRejected('Your NIP is linked to another MIZAN login. Please contact an admin.');
        }

        try {
            return $this->directory->linkLogin($employee, $claims['sub'], mb_strtolower($claims['preferred_username']));
        } catch (KeycloakException $e) {
            report($e);
            throw new LoginRejected('MIZAN cannot open your session right now. Please try again.');
        }
    }

    /** A locked account for someone not registered yet, with the name and photo Google gave. */
    private function signUp(array $claims): User
    {
        $user = User::create([
            'keycloak_id' => $claims['sub'],
            'name' => trim(($claims['given_name'] ?? '').' '.($claims['family_name'] ?? '')) ?: ($claims['name'] ?? $claims['email']),
            'email' => mb_strtolower($claims['email']),
            'role' => Role::User,
            'is_active' => true,
            'signup_status' => SignupStatus::Profile,
            'last_login_at' => now(),
        ]);
        if (! empty($claims['idp_picture'])) {
            $this->importAvatar($user, $claims['idp_picture']);
            $user->save();
        }

        return $user;
    }

    /** Ambil foto dari SSO (misalnya Google) kalau admin belum mengunggah foto. */
    private function importAvatar(User $user, string $url): void
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $host || ! Str::is(config('keycloak.avatar_allowed_hosts'), $host)) {
            return;
        }

        try {
            $response = Http::timeout(5)->withOptions(['allow_redirects' => false])->get($url);
            if (! $response->successful() || strlen($response->body()) > 2 * 1024 * 1024) {
                return;
            }

            // Redrawn like an uploaded photo: whatever the other server sent is not stored as is
            $path = $this->directory->storePhotoBytes($response->body());
            if (! $path) {
                return;
            }
            $user->avatar_path = $path;

            // Simpan juga di Keycloak supaya layanan lain mendapat foto yang sama
            $this->keycloak->setAttribute($user->keycloak_id, 'picture', $this->directory->photoUrl($path));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
