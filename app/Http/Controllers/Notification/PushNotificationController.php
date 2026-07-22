<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Notifications\NewNotification;

class PushNotificationController extends Controller
{
    public function users()
    {
        $users = User::has('fcmTokens')
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        return response()->json($users);
    }

    public function send(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'title'   => 'required|string|max:255',
            'message' => 'required|string|max:1000',
        ]);

        $user = User::findOrFail($request->user_id);

        if (!$user->fcmTokens()->exists()) {
            return response()->json([
                'success' => false,
                'error'   => 'This user has no FCM token registered.',
            ], 422);
        }

        $user->notify(new NewNotification([
            'type'    => 'admin_message',
            'title'   => $request->title,
            'message' => $request->message,
            'user_id' => $user->id,
        ]));

        return response()->json([
            'success' => true,
            'message' => "Notification sent to {$user->name}",
        ]);
    }
}
