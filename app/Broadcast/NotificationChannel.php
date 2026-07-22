<?php

namespace App\Broadcast;

use App\Models\User;

class NotificationChannel
{
    /**
     * Authorize user notification channel.
     */
    public function join(User $user, int $id): bool
    {
        return $user->id === $id;
    }
}