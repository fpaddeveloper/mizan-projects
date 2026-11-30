<?php

namespace App\Services;

use App\Images\ImageSanitizer;
use App\Images\InvalidImage;
use App\Keycloak\AdminApi;
use App\Models\Branch;
use App\Models\Religion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Mendaftarkan dan mengubah user di Keycloak (sumber utama) sekaligus di database lokal.
 */
class UserDirectory
{
    // Longest side of a stored profile photo, in pixels
    private const PHOTO_SIDE = 512;

    public function __construct(private AdminApi $keycloak, private ImageSanitizer $images) {}

    /**
     * @param  array{name:string,email:string,nip:?string,job_title:?string,marketing_name:?string,division:?string,role:string,branch_id:?int}  $data
     */
    public function create(array $data, ?UploadedFile $photo = null): User
    {
        $data['email'] = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
        $data['area'] = $this->areaOf($data['branch_id'] ?? null);
        $avatarPath = $photo ? $this->storePhoto($photo) : null;

        // No email yet: only in Mizan, until they sign up or an admin adds their email
        if ($data['email'] === null) {
            return User::create([...$data, 'avatar_path' => $avatarPath, 'is_active' => true]);
        }

        $keycloakId = $this->keycloak->createUser([
            'username' => $data['email'],
            'email' => $data['email'],
            'emailVerified' => true,
            'enabled' => true,
            'firstName' => $data['name'],
            'attributes' => $this->attributes($data, $avatarPath),
        ]);

        try {
            $this->keycloak->setAppRole($keycloakId, $data['role']);

            return DB::transaction(fn () => User::create([
                ...$data,
                'keycloak_id' => $keycloakId,
                'avatar_path' => $avatarPath,
                'is_active' => true,
            ]));
        } catch (Throwable $e) {
            // Batalkan di Keycloak supaya data tidak setengah jadi
            rescue(fn () => $this->keycloak->deleteUser($keycloakId), report: false);
            if ($avatarPath) {
                Storage::disk('public')->delete($avatarPath);
            }
            throw $e;
        }
    }

    public function update(User $user, array $data, ?UploadedFile $photo = null): User
    {
        $data['email'] = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;
        $data['area'] = $this->areaOf($data['branch_id'] ?? null);
        $oldAvatar = $user->avatar_path;
        $avatarPath = $photo ? $this->storePhoto($photo) : $oldAvatar;

        if ($user->keycloak_id === null) {
            return $this->updateUnlinked($user, $data, $avatarPath, $photo ? $oldAvatar : null);
        }
        if ($data['email'] === null && ! $user->signsInWithUsername()) {
            throw ValidationException::withMessages(['email' => 'This person signs in with this email, so it can\'t be emptied.']);
        }

        // An account signing in with a username keeps it; Keycloak would take a new email as its username
        $login = $user->signsInWithUsername() ? [] : [
            'username' => $data['email'],
            'email' => $data['email'],
            'emailVerified' => true,
        ];
        $this->keycloak->updateUser($user->keycloak_id, [
            ...$login,
            'firstName' => $data['name'],
            'attributes' => $this->attributes($data, $avatarPath),
        ]);

        if ($data['role'] !== $user->role->value) {
            $this->keycloak->setAppRole($user->keycloak_id, $data['role']);
        }

        $user->update([...$data, 'avatar_path' => $avatarPath]);

        if ($photo && $oldAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return $user;
    }

    /**
     * Data from the HR employee file (NIP, name, position, division, branch). A linked account gets it in
     * Keycloak first, which its next sign-in reads back.
     *
     * @param  array{nip?: ?string, name?: string, job_title?: ?string, division?: ?string, branch_id?: ?int}  $fields
     */
    public function applyEmployeeData(User $user, array $fields): User
    {
        if (array_key_exists('branch_id', $fields)) {
            $fields['area'] = $this->areaOf($fields['branch_id']);
        }
        if ($user->keycloak_id !== null) {
            $attributes = [];
            foreach (['nip', 'job_title', 'division', 'area'] as $key) {
                if (array_key_exists($key, $fields)) {
                    $attributes[$key] = filled($fields[$key]) ? [$fields[$key]] : [];
                }
            }
            if (array_key_exists('branch_id', $fields)) {
                $code = $fields['branch_id'] ? Branch::whereKey($fields['branch_id'])->value('code') : null;
                $attributes['branch'] = $code ? [$code] : [];
            }
            $changes = ['attributes' => $attributes];
            if (isset($fields['name'])) {
                $changes += ['firstName' => $fields['name'], 'lastName' => ''];
            }
            $this->keycloak->updateUser($user->keycloak_id, $changes);
        }
        $user->update($fields);

        return $user;
    }

    /**
     * Someone known only in Mizan (from the HR file, or added without an email). Giving them an email makes
     * their Keycloak account, so they can sign in.
     */
    private function updateUnlinked(User $user, array $data, ?string $avatarPath, ?string $replacedAvatar): User
    {
        if ($data['email'] !== null) {
            $keycloakId = $this->keycloak->createUser([
                'username' => $data['email'],
                'email' => $data['email'],
                'emailVerified' => true,
                'enabled' => $user->is_active,
                'firstName' => $data['name'],
                'attributes' => $this->attributes($data, $avatarPath),
            ]);
            try {
                $this->keycloak->setAppRole($keycloakId, $data['role']);
            } catch (Throwable $e) {
                rescue(fn () => $this->keycloak->deleteUser($keycloakId), report: false);
                throw $e;
            }
            $data['keycloak_id'] = $keycloakId;
        }
        $user->forceFill([...$data, 'avatar_path' => $avatarPath])->save();
        if ($replacedAvatar) {
            Storage::disk('public')->delete($replacedAvatar);
        }

        return $user;
    }

    /**
     * The Keycloak account of an employee who signs in through the bank (no email): username is their NIP.
     * Made the first time, or picked up when one with that NIP is there already. Returns its id.
     */
    public function ensureLogin(User $user): string
    {
        if ($user->keycloak_id !== null) {
            return $user->keycloak_id;
        }
        $username = mb_strtolower((string) $user->nip);
        $id = $this->keycloak->findUserByUsername($username)['id'] ?? null;
        if ($id === null) {
            $id = $this->keycloak->createUser([
                'username' => $username,
                'enabled' => $user->is_active,
                'firstName' => $user->name,
                'attributes' => $this->attributes($user->only(['nip', 'job_title', 'marketing_name', 'division', 'branch_id', 'area', 'religion_id']), $user->avatar_path),
            ]);
            try {
                $this->keycloak->setAppRole($id, $user->role->value);
            } catch (Throwable $e) {
                rescue(fn () => $this->keycloak->deleteUser($id), report: false);
                throw $e;
            }
        }
        $user->forceFill(['keycloak_id' => $id, 'username' => $user->username ?? $username])->save();

        return $id;
    }

    /**
     * Ties an employee to the Keycloak user their first sign-in through the bank's portal made. That user
     * starts empty, so Mizan's data goes to Keycloak, and the next token carries it.
     */
    public function linkLogin(User $user, string $keycloakId, string $username): User
    {
        $this->keycloak->updateUser($keycloakId, [
            'firstName' => $user->name,
            'attributes' => $this->attributes($user->only(['nip', 'job_title', 'marketing_name', 'division', 'branch_id', 'area', 'religion_id']), $user->avatar_path),
        ]);
        $this->keycloak->setAppRole($keycloakId, $user->role->value);
        $user->forceFill(['keycloak_id' => $keycloakId, 'username' => $user->username ?? $username, 'last_login_at' => now()])->save();

        return $user;
    }

    /**
     * Gives the account its own password, for signing in with a username (or its email) and password in the
     * app, e.g. the board of directors or outsource staff, whom the bank's auth-service doesn't know. Someone without a login
     * gets one first: with their email when they have one, otherwise with [username], which Keycloak keeps
     * for good.
     *
     * @throws ValidationException when the username is missing or taken
     */
    public function setPassword(User $user, ?string $username, string $password): User
    {
        if ($user->keycloak_id === null) {
            $username = $user->email ?? mb_strtolower(trim((string) $username));
            if ($username === '') {
                throw ValidationException::withMessages(['login_username' => 'Pick the username they will sign in with.']);
            }
            if ($this->keycloak->findUserByUsername($username) !== null) {
                throw ValidationException::withMessages([$user->email ? 'email' : 'login_username' => 'This username is already taken in Keycloak.']);
            }
            $id = $this->keycloak->createUser([
                'username' => $username,
                ...($user->email ? ['email' => $user->email, 'emailVerified' => true] : []),
                'enabled' => $user->is_active,
                'firstName' => $user->name,
                'attributes' => $this->attributes($user->only(['nip', 'job_title', 'marketing_name', 'division', 'branch_id', 'area', 'religion_id']), $user->avatar_path),
            ]);
            try {
                $this->keycloak->setAppRole($id, $user->role->value);
            } catch (Throwable $e) {
                rescue(fn () => $this->keycloak->deleteUser($id), report: false);
                throw $e;
            }
            $user->forceFill(['keycloak_id' => $id, 'username' => $user->email ? null : $username])->save();
        }

        $this->keycloak->setPassword($user->keycloak_id, $password);
        $user->forceFill(['password_set_at' => now()])->save();

        return $user;
    }

    public function usernameTaken(string $username): bool
    {
        return $this->keycloak->findUserByUsername(mb_strtolower(trim($username))) !== null;
    }

    /** Takes the password away again: it is replaced by one nobody knows, and their sessions end. */
    public function removePassword(User $user): void
    {
        if ($user->keycloak_id !== null) {
            $this->keycloak->setPassword($user->keycloak_id, Str::password(40));
            $this->keycloak->logoutUser($user->keycloak_id);
        }
        $user->forceFill(['password_set_at' => null])->save();
    }

    /**
     * The user changes their own photo from the app. Keycloak gets the new URL so other services show it too.
     *
     * @throws InvalidImage
     */
    public function changePhoto(User $user, UploadedFile $photo): User
    {
        $old = $user->avatar_path;
        $path = $this->storePhoto($photo);

        try {
            $this->keycloak->setAttribute($user->keycloak_id, 'picture', $this->photoUrl($path));
            $user->update(['avatar_path' => $path]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $user;
    }

    /** The user picks their religion in the app. Keycloak gets it first, like every profile attribute. */
    public function changeReligion(User $user, Religion $religion): User
    {
        $this->keycloak->setAttribute($user->keycloak_id, 'religion', $religion->name);
        $user->update([
            'religion_id' => $religion->id,
            // The access token in use still carries the old religion; hold off the next sync from it
            'last_login_at' => now(),
        ]);

        return $user;
    }

    /**
     * After a religion is renamed, gives its users the new name in Keycloak. Best effort per user; returns a
     * warning when some could not be updated there (the database is already correct).
     */
    public function syncReligionUsers(Religion $religion): ?string
    {
        $failed = 0;
        $users = $religion->users()->whereNotNull('keycloak_id')->get();
        foreach ($users as $user) {
            try {
                $this->keycloak->setAttribute($user->keycloak_id, 'religion', $religion->name);
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        }

        return $failed === 0 ? null : "Saved, but $failed of {$users->count()} users could not be updated in Keycloak.";
    }

    /**
     * Saves a photo as a fresh JPEG and returns its path on the public disk. Null when it is not a usable photo.
     */
    public function storePhotoBytes(string $bytes): ?string
    {
        try {
            return $this->savePhoto($bytes);
        } catch (InvalidImage) {
            return null;
        }
    }

    public function setActive(User $user, bool $active): void
    {
        if ($user->keycloak_id !== null) {
            $this->keycloak->updateUser($user->keycloak_id, ['enabled' => $active]);

            if (! $active) {
                // Akses langsung putus di semua layanan
                $this->keycloak->logoutUser($user->keycloak_id);
            }
        }

        $user->update(['is_active' => $active]);
    }

    /**
     * Sync users of the given branches after a branch code/area change or an area rename: users.area follows the
     * branch's area, then the Keycloak "branch" and "area" attributes. Keycloak is best effort per user; returns a
     * warning when some users could not be updated there (the database is already correct).
     *
     * @param  array<int>  $branchIds
     */
    public function syncBranchUsers(array $branchIds): ?string
    {
        $failed = 0;
        $total = 0;
        $branches = Branch::with('area')->whereIn('id', $branchIds)->get();

        foreach ($branches as $branch) {
            $area = $branch->area?->name;
            $branch->users()->update(['area' => $area]);

            foreach ($branch->users()->whereNotNull('keycloak_id')->get() as $user) {
                $total++;
                try {
                    $this->keycloak->updateUser($user->keycloak_id, ['attributes' => [
                        'branch' => [$branch->code],
                        'area' => $area === null ? [] : [$area],
                    ]]);
                } catch (Throwable $e) {
                    report($e);
                    $failed++;
                }
            }
        }

        return $failed === 0 ? null : "Saved, but $failed of $total users could not be updated in Keycloak.";
    }

    public function photoUrl(?string $path): ?string
    {
        return $path ? url(Storage::disk('public')->url($path)) : null;
    }

    private function attributes(array $data, ?string $avatarPath): array
    {
        $branchCode = isset($data['branch_id']) ? Branch::find($data['branch_id'])?->code : null;

        return [
            'nip' => filled($data['nip'] ?? null) ? [$data['nip']] : [],
            'job_title' => filled($data['job_title'] ?? null) ? [$data['job_title']] : [],
            'marketing_name' => filled($data['marketing_name'] ?? null) ? [$data['marketing_name']] : [],
            'division' => filled($data['division'] ?? null) ? [$data['division']] : [],
            'branch' => $branchCode ? [$branchCode] : [],
            'area' => filled($data['area'] ?? null) ? [$data['area']] : [],
            'religion' => ($religion = $this->religionName($data['religion_id'] ?? null)) ? [$religion] : [],
            'picture' => $avatarPath ? [$this->photoUrl($avatarPath)] : [],
        ];
    }

    private function religionName(?int $religionId): ?string
    {
        return $religionId ? Religion::whereKey($religionId)->value('name') : null;
    }

    /** A user's area follows their branch. */
    private function areaOf(?int $branchId): ?string
    {
        return $branchId ? Branch::with('area')->find($branchId)?->area?->name : null;
    }

    /**
     * Profile photos are public (other services and every employee see them), so they are redrawn
     * as a small JPEG with no metadata and a random name.
     *
     * @throws InvalidImage
     */
    private function storePhoto(UploadedFile $photo): string
    {
        return $this->savePhoto($photo->get());
    }

    private function savePhoto(string $bytes): string
    {
        [$image] = $this->images->jpegs($bytes, [self::PHOTO_SIDE], 85);
        $path = 'avatars/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $image->bytes);

        return $path;
    }
}
