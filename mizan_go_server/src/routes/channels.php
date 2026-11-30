<?php

use App\Chat\Helpdesk;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Which parts of the app changed for one person (App\Events\AppChanged)
Broadcast::channel('user.{id}', function (User $user, int $id) {
    return $user->id === $id;
}, ['guards' => ['api']]);

// Which parts of the app changed for everyone signed in
Broadcast::channel('app', fn (User $user) => true, ['guards' => ['api']]);

// Messages and updates of one person's own chats
Broadcast::channel('chat.user.{id}', function (User $user, int $id) {
    return $user->id === $id;
}, ['guards' => ['api']]);

// Every chat's messages and updates, for the helpdesk only
Broadcast::channel('chat.desk.{deskId}', function (User $user, int $deskId) {
    $helpdesk = app(Helpdesk::class);

    return $helpdesk->is($user) && $helpdesk->desk()->id === $deskId ? ['id' => $user->id, 'name' => $user->name] : false;
}, ['guards' => ['api']]);
