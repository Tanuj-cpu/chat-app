<?php

use Illuminate\Support\Facades\Broadcast;
use App\Broadcast\ChatChannel;
use App\Broadcast\PresenceChannel;
use App\Broadcast\NotificationChannel;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

Broadcast::channel('private-chat.{conversationId}', function ($user, $conversationId) {
    return app(ChatChannel::class)->join($user, $conversationId);
});

Broadcast::channel('presence-online', function ($user) {
    return app(PresenceChannel::class)->join($user);
});

Broadcast::channel('private-user.{id}', function ($user, $id) {
    return app(NotificationChannel::class)->join($user, (int) $id);
});