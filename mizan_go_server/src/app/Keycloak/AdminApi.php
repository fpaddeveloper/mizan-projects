<?php

namespace App\Keycloak;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Keycloak Admin REST API, memakai service account client "mizan-admin".
 */
class AdminApi
{
    private function baseUrl(): string
    {
        return config('keycloak.internal_url').'/admin/realms/'.config('keycloak.realm');
    }

    private function token(): string
    {
        return Cache::remember('keycloak.admin_token', now()->addSeconds(50), function () {
            $response = Http::asForm()->timeout(10)->post(
                config('keycloak.internal_url').'/realms/'.config('keycloak.realm').'/protocol/openid-connect/token',
                [
                    'grant_type' => 'client_credentials',
                    'client_id' => config('keycloak.admin_client_id'),
                    'client_secret' => config('keycloak.admin_client_secret'),
                ],
            );

            if ($response->failed()) {
                throw new KeycloakException('Keycloak service account login failed: '.$response->body());
            }

            return $response->json('access_token');
        });
    }

    private function http(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(10)->baseUrl($this->baseUrl());
    }

    private function check(Response $response, string $action): Response
    {
        if ($response->failed()) {
            throw new KeycloakException("Keycloak failed to $action (HTTP {$response->status()}): ".$response->body(), $response->status());
        }

        return $response;
    }

    public function findUserByEmail(string $email): ?array
    {
        $users = $this->check($this->http()->get('/users', ['email' => $email, 'exact' => 'true']), 'search users')->json();

        return $users[0] ?? null;
    }

    public function findUserByUsername(string $username): ?array
    {
        $users = $this->check($this->http()->get('/users', ['username' => $username, 'exact' => 'true']), 'search users')->json();

        return $users[0] ?? null;
    }

    /** Sets the user's Keycloak password (not temporary). */
    public function setPassword(string $id, string $password): void
    {
        $this->check($this->http()->put("/users/$id/reset-password", ['type' => 'password', 'value' => $password, 'temporary' => false]), 'set password');
    }

    public function getUser(string $id): array
    {
        return $this->check($this->http()->get("/users/$id"), 'fetch user')->json();
    }

    /** Membuat user dan mengembalikan ID-nya. */
    public function createUser(array $representation): string
    {
        $response = $this->http()->post('/users', $representation);

        if ($response->status() === 409) {
            throw new KeycloakException('Email is already registered in Keycloak.', 409);
        }
        $this->check($response, 'create user');

        return basename($response->header('Location'));
    }

    /**
     * Perbarui user. Data lama diambil dulu lalu digabung,
     * supaya atribut lain (misalnya idp_picture) tidak terhapus.
     */
    public function updateUser(string $id, array $changes): void
    {
        $current = $this->getUser($id);

        $attributes = array_merge($current['attributes'] ?? [], $changes['attributes'] ?? []);
        $attributes = array_filter($attributes, fn ($v) => $v !== [] && $v !== null && $v !== [null] && $v !== ['']);

        $body = array_merge(
            array_intersect_key($current, array_flip(['username', 'email', 'firstName', 'lastName', 'enabled', 'emailVerified'])),
            array_diff_key($changes, ['attributes' => true]),
            ['attributes' => (object) $attributes],
        );

        $this->check($this->http()->put("/users/$id", $body), 'update user');
    }

    public function setAttribute(string $id, string $name, ?string $value): void
    {
        $this->updateUser($id, ['attributes' => [$name => $value === null ? [] : [$value]]]);
    }

    public function deleteUser(string $id): void
    {
        $this->check($this->http()->delete("/users/$id"), 'delete user');
    }

    /** Putuskan semua sesi login user di semua layanan. */
    public function logoutUser(string $id): void
    {
        $this->check($this->http()->post("/users/$id/logout"), 'log out user');
    }

    /** Set role Mizan (client role "mizan"), menggantikan role sebelumnya. */
    public function setAppRole(string $userId, string $role): void
    {
        $clientUuid = $this->appClientUuid();
        $path = "/users/$userId/role-mappings/clients/$clientUuid";

        // Cukup kirim id & name (field lain seperti "attributes" bisa ditolak Keycloak)
        $only = fn (array $r) => ['id' => $r['id'], 'name' => $r['name']];

        $current = array_map($only, $this->check($this->http()->get($path), 'read roles')->json());
        if ($current) {
            $this->check($this->http()->send('DELETE', $path, ['json' => $current]), 'remove roles');
        }

        $roleRep = $this->check($this->http()->get("/clients/$clientUuid/roles/$role"), 'read roles')->json();
        $this->check($this->http()->post($path, [$only($roleRep)]), 'add role');
    }

    private function appClientUuid(): string
    {
        return Cache::rememberForever('keycloak.app_client_uuid', function () {
            $clients = $this->check(
                $this->http()->get('/clients', ['clientId' => config('keycloak.app_client_id')]),
                'find client',
            )->json();

            if (empty($clients)) {
                throw new KeycloakException('Client '.config('keycloak.app_client_id').' not found.');
            }

            return $clients[0]['id'];
        });
    }
}
