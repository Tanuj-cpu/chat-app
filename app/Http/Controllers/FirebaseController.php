<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseService;

class FirebaseController extends Controller
{
    protected FirebaseService $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    /**
     * Save/refresh the FCM token for the authenticated user.
     */
    public function saveToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string|max:500',
        ]);

        $previous = $request->session()->get('fcm_token');
        $this->firebaseService->saveToken($request->token);
        $request->session()->put('fcm_token', $request->token);

        if ($previous !== null && $previous !== $request->token) {
            $this->firebaseService->deleteToken($previous);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Delete the specified FCM token on logout.
     */
    public function deleteToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string|max:500',
        ]);

        $this->firebaseService->deleteToken($request->token);
        if ($request->session()->get('fcm_token') === $request->token) {
            $request->session()->forget('fcm_token');
        }

        return response()->json(['success' => true]);
    }
}
