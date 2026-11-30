<?php

namespace App\Services;

use App\Employees\Names;
use App\Enums\Role;
use App\Enums\SignupStatus;
use App\Keycloak\AdminApi;
use App\Models\Branch;
use App\Models\PushNotification;
use App\Models\User;
use App\Push\Audience;
use App\Push\PushNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Self sign-ups with Google: the person fills in their profile, an admin approves or rejects it.
 * The profile goes to Keycloak too, so it is in their token once approved.
 */
class Signups
{
    public function __construct(private AdminApi $keycloak, private PushNotifier $push) {}

    /**
     * Who they say they are. With a NIP, the NIP and the name must match an employee from the HR file;
     * without one, the name and the branch. A match is linked to that employee when an admin approves;
     * without a match they need a branch and a job title, and become a new user.
     *
     * @param  array{name: string, nip?: ?string, branch_id?: ?int, job_title?: ?string, marketing_name?: ?string}  $data
     */
    public function submit(User $user, array $data): User
    {
        if (! in_array($user->signup_status, [SignupStatus::Profile, SignupStatus::Waiting, SignupStatus::Rejected], true)) {
            throw ValidationException::withMessages(['signup' => 'This account is already approved.']);
        }
        $name = trim($data['name']);
        // Typed with or without the dots, as on the employee card
        $nip = Names::nip($data['nip'] ?? null);
        $branchId = filled($data['branch_id'] ?? null) ? (int) $data['branch_id'] : null;
        $code = filled($data['marketing_name'] ?? null) ? trim($data['marketing_name']) : null;

        $employee = $this->findEmployee($name, $nip, $branchId);
        if ($employee) {
            $branch = $employee->branch;
            $profile = [
                'name' => $employee->name,
                'nip' => $employee->nip,
                'branch_id' => $employee->branch_id,
                'area' => $branch?->area?->name,
                'job_title' => $employee->job_title,
                'division' => $employee->division,
                'marketing_name' => $code ?? $employee->marketing_name,
            ];
        } else {
            $errors = array_filter([
                'nip' => $nip ? 'This NIP and name are not in the employee data. Check them, or leave the NIP empty and pick your branch.' : null,
                'branch_id' => ! $nip && ! $branchId ? 'Pick your branch.' : null,
                'job_title' => ! $nip && blank($data['job_title'] ?? null) ? 'Your name is not in the employee data of this branch, so enter your job title.' : null,
            ]);
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
            $branch = Branch::findOrFail($branchId);
            $profile = [
                'name' => $name,
                'nip' => null,
                'branch_id' => $branch->id,
                'area' => $branch->area?->name,
                'job_title' => trim($data['job_title']),
                'division' => null,
                'marketing_name' => $code,
            ];
        }
        if ($profile['marketing_name'] && User::where('marketing_name', $profile['marketing_name'])->whereKeyNot($user->id)->whereKeyNot($employee?->id ?? 0)->exists()) {
            throw ValidationException::withMessages(['marketing_name' => 'This sales code is already used by another account.']);
        }

        $this->keycloak->updateUser($user->keycloak_id, [
            'firstName' => $profile['name'],
            'lastName' => '',
            'attributes' => [
                'nip' => $profile['nip'] ? [$profile['nip']] : [],
                'job_title' => $profile['job_title'] ? [$profile['job_title']] : [],
                'division' => $profile['division'] ? [$profile['division']] : [],
                'marketing_name' => $profile['marketing_name'] ? [$profile['marketing_name']] : [],
                'branch' => $branch ? [$branch->code] : [],
                'area' => $profile['area'] ? [$profile['area']] : [],
            ],
        ]);

        $first = $user->signup_status !== SignupStatus::Waiting;
        // The employee keeps their NIP; this account only points at them until it is approved
        $user->forceFill([
            ...$profile,
            'nip' => $employee ? null : $profile['nip'],
            'signup_match_id' => $employee?->id,
            'signup_status' => SignupStatus::Waiting,
            'signup_note' => null,
            'signup_sent_at' => now(),
        ])->save();

        if ($first) {
            $where = $branch?->name ?? 'no branch';
            $this->push->create([
                'kind' => PushNotification::KIND_SIGNUP,
                'title' => 'Pendaftaran baru',
                'body' => $employee
                    ? "{$user->name} ({$where}) mendaftar lewat Google, cocok dengan data pegawai NIP {$employee->nip}, dan menunggu persetujuan."
                    : "{$user->name} ({$where}) mendaftar lewat Google dan menunggu persetujuan.",
                'target' => 'home',
            ], new Audience(roles: [Role::Admin->value, Role::AdminUser->value, Role::SuperAdmin->value]));
        }

        return $user;
    }

    /**
     * The approved account. A sign-up that matched an employee is merged into that employee, who keeps
     * their history, groups and NIP and gets this login, so the returned user is the employee.
     */
    public function approve(User $user, User $admin): User
    {
        $this->expectWaiting($user);
        $employee = $user->signupMatch;
        if ($user->signup_match_id && ! $this->isLinkable($employee)) {
            throw ValidationException::withMessages(['signup' => 'The employee this sign-up matched already has a login or is inactive. Reject it, or edit that employee.']);
        }
        if (! $employee) {
            $user->update(['signup_status' => null, 'signup_note' => null]);
            $this->tell($user, 'Akun disetujui', 'Akun MIZAN Anda sudah disetujui. Selamat bekerja!', $admin);

            return $user;
        }

        DB::transaction(function () use ($user, $employee) {
            $login = $user->only(['keycloak_id', 'email', 'last_login_at']);
            $avatar = $employee->avatar_path ?? $user->avatar_path;
            $religion = $employee->religion_id ?? $user->religion_id;
            $code = $user->marketing_name;
            // The phone stays registered for notifications, and the sign-in history stays theirs
            DB::table('device_tokens')->where('user_id', $user->id)->update(['user_id' => $employee->id]);
            DB::table('activity_logs')->where('user_id', $user->id)->update(['user_id' => $employee->id]);
            $user->delete();
            $employee->forceFill([
                ...$login,
                'avatar_path' => $avatar,
                'religion_id' => $religion,
                'marketing_name' => $code ?? $employee->marketing_name,
            ])->save();
        });
        $this->tell($employee, 'Akun disetujui', 'Akun MIZAN Anda sudah disetujui. Selamat bekerja!', $admin);

        return $employee;
    }

    /** An employee from the HR file who has no login yet. */
    private function findEmployee(string $name, ?string $nip, ?int $branchId): ?User
    {
        $key = Names::person($name);
        $candidates = User::with('branch.area')
            ->whereNull('keycloak_id')
            ->whereNull('signup_status')
            ->where('is_active', true);
        if ($nip !== null) {
            $employee = $candidates->whereRaw('upper(nip) = ?', [mb_strtoupper($nip)])->first();

            return $employee && Names::person($employee->name) === $key ? $employee : null;
        }
        if ($branchId === null) {
            return null;
        }
        $same = $candidates->where('branch_id', $branchId)->get()->filter(fn (User $u) => Names::person($u->name) === $key);

        // Two people with the same name in one branch: the NIP has to tell them apart
        return $same->count() === 1 ? $same->first() : null;
    }

    private function isLinkable(?User $employee): bool
    {
        return $employee !== null && $employee->keycloak_id === null && $employee->signup_status === null && $employee->is_active;
    }

    public function reject(User $user, User $admin, string $note): User
    {
        $this->expectWaiting($user);
        $note = mb_substr(trim($note), 0, 300);
        if ($note === '') {
            throw ValidationException::withMessages(['note' => 'Say why, so they can fix it.']);
        }
        $user->forceFill(['signup_status' => SignupStatus::Rejected, 'signup_note' => $note, 'signup_match_id' => null])->save();
        $this->tell($user, 'Pendaftaran belum disetujui', $note, $admin);

        return $user;
    }

    private function expectWaiting(User $user): void
    {
        if ($user->signup_status !== SignupStatus::Waiting) {
            throw ValidationException::withMessages(['signup' => 'This sign-up is not waiting for approval.']);
        }
    }

    private function tell(User $user, string $title, string $body, User $by): void
    {
        $this->push->create([
            'kind' => PushNotification::KIND_SIGNUP,
            'title' => $title,
            'body' => $body,
            'target' => 'home',
        ], Audience::people([$user->id]), $by);
    }
}
