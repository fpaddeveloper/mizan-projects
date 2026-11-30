<?php

namespace App\Http\Resources;

use App\Home\HomeParts;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'nip' => $this->nip,
            'job_title' => $this->job_title,
            'marketing_name' => $this->marketing_name,
            'division' => $this->division,
            'area' => $this->area,
            'religion' => $this->religion?->toApi(),
            'role' => $this->role->value,
            'branch' => $this->branch ? ['code' => $this->branch->code, 'name' => $this->branch->name] : null,
            'avatar_url' => $this->avatarUrl(),
            // Set for a Google sign-up not approved yet: profile, waiting or rejected
            'signup_status' => $this->signup_status?->value,
            'signup_note' => $this->signup_note,
            // The sign-up was found in the employee data and is linked to it once approved
            'signup_matched' => $this->signup_match_id !== null,
            // What the groups let them do in the admin (all of it for admins)
            'permissions' => $this->resource->access()->list(),
            // How they arranged their Home: {order, hidden} (App\Home\HomeParts)
            'home' => HomeParts::of($this->resource),
            // The app's WebSocket (Laravel Reverb): channels user.{id} and app say what to load again
            'realtime' => config('broadcasting.default') === 'reverb'
                ? ['key' => config('broadcasting.connections.reverb.key')]
                : null,
        ];
    }
}
