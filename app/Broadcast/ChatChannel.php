<?php

namespace App\Broadcast;

use App\Models\Chat\Conversation;
use App\Models\User;

class ChatChannel
{
    /**
     * Authorize user to join a private chat channel.
     */
    public function join(User $user, int $conversationId): bool
    {
        $conversation = Conversation::find($conversationId);

        if (! $conversation) {
            return false;
        }

        return $conversation
            ->participants()
            ->where('user_id', $user->id)
            ->exists();
    }
}