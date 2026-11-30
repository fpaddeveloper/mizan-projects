<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Keycloak\KeycloakException;
use App\Models\Branch;
use App\Services\Signups;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The profile a Google sign-up fills in before an admin approves it. */
class SignupController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'status' => $user->signup_status?->value,
            'note' => $user->signup_note,
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'nip' => $user->nip ?? $user->signupMatch?->nip,
                'branch_id' => $user->branch_id,
                'job_title' => $user->job_title,
                'marketing_name' => $user->marketing_name,
            ],
            // Found in the employee data: the data the admin will approve
            'employee' => $user->signup_match_id ? [
                'name' => $user->name,
                'nip' => $user->signupMatch?->nip,
                'job_title' => $user->job_title,
                'division' => $user->division,
            ] : null,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
        ]]);
    }

    public function store(Request $request, Signups $signups): UserResource|JsonResponse
    {
        $user = $request->user();
        // Which of these are needed depends on whether they are in the employee data (see Signups::submit)
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nip' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'job_title' => ['nullable', 'string', 'max:120'],
            'marketing_name' => ['nullable', 'string', 'max:60'],
        ]);

        try {
            $user = $signups->submit($user, $data);
        } catch (KeycloakException $e) {
            report($e);

            return response()->json(['message' => 'Could not save your profile right now. Please try again.'], 503);
        }

        return new UserResource($user->load(['branch', 'religion']));
    }
}
