<?php

namespace App\Channels;

use App\Services\FirebaseService;
use Illuminate\Notifications\Notification;

class FirebaseChannel
{
    public function __construct(
        protected FirebaseService $firebaseService
    ) {
    }

    /**
     * Send the notification.
     */
    public function send($notifiable, Notification $notification): void
    {
        // Notification must implement toFirebase()
        if (!method_exists($notification, 'toFirebase')) {
            return;
        }

        // Retrieve all tokens associated with the notifiable model
        $tokens = [];
        if (method_exists($notifiable, 'fcmTokens')) {
            $tokens = $notifiable->fcmTokens()->pluck('token')->filter()->toArray();
        }

        if (empty($tokens)) {
            return;
        }

        // Retrieve the FCM payload
        $payload = $notification->toFirebase($notifiable);

        // Dispatch individually to each device
        foreach ($tokens as $token) {
            try {
                $this->firebaseService->send(
                    token: $token,
                    payload: $payload
                );
            } catch (\Exception $e) {
                // Log issues but don't break the loop, so other devices still receive it.
                // Invalid/unregistered tokens are deleted automatically inside FirebaseService::send().
                \Log::warning("Failed to send FCM notification to token {$token}: " . $e->getMessage());
            }
        }
    }
}