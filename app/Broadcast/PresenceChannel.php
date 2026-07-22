<?php

namespace App\Broadcast;

use App\Models\User;

class PresenceChannel
{
    /**
     * Authorize presence channel.
     *
     * Returning an array enables Presence Channels.
     */
    public function join(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}