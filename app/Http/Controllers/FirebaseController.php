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

        $this->firebaseService->saveToken($request->token);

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

        return response()->json(['success' => true]);
    }
}
