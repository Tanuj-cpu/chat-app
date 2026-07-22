<?php

namespace App\Services;

use Firebase\JWT\JWT;
use App\Models\User;
use App\Models\UserFcmToken;
use Illuminate\Support\Facades\Http;

class FirebaseService
{
    private $projectId;
    private $clientEmail;
    private $privateKey;
    protected $firebaseToken;

    public function __construct()
    {
        $config = json_decode(
            file_get_contents(storage_path('app/firebase/firebase_credentials.json')),
            true
        );

        $this->projectId = $config['project_id'];
        $this->clientEmail = $config['client_email'];
        $this->privateKey = $config['private_key'];
    }

    /**
     * Generate a Firebase token (OAuth2 access token) using service account.
     */
    public function generateFirebaseToken(): string
    {
        if ($this->firebaseToken) {
            return $this->firebaseToken;
        }

        $now = time();
        $payload = [
            'iss' => $this->clientEmail,
            'sub' => $this->clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600, // Token valid for 1 hour
        ];

        $jwt = JWT::encode($payload, $this->privateKey, 'RS256');

        $response = Http::asForm()->post(
            'https://oauth2.googleapis.com/token',
            [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt
            ]
        );

        $data = $response->json();
        if (!isset($data['access_token'])) {
            \Log::error('FCM Token generation failed: ' . json_encode($data));
            throw new \Exception('Failed to generate Firebase OAuth2 token: ' . ($data['error_description'] ?? $data['error'] ?? 'Unknown error'));
        }

        $this->firebaseToken = $data['access_token'];
        return $this->firebaseToken;
    }

    /**
     * Send a notification to a specific FCM token.
     */
    public function send(string $token, array $payload): void
    {
        $this->firebaseToken = $this->generateFirebaseToken();

        $data = $payload['data'] ?? [];
        $data = array_map('strval', $data);

        $body = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $payload['title'] ?? '',
                    'body'  => $payload['body'] ?? '',
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'sound'        => 'default',
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    ],
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'sound'             => 'default',
                            'badge'             => 1,
                            'content-available' => 1,
                        ],
                    ],
                    'headers' => ['apns-priority' => '10'],
                ],
            ],
        ];

        if (!empty($data)) {
            $body['message']['data'] = $data;
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->firebaseToken,
            'Content-Type'  => 'application/json',
        ])->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", $body);

        $this->handleResponse($response, $token);
    }

    /**
     * Save the FCM token for the authenticated user.
     */
    public function saveToken(string $token): void
    {
        $user = auth()->user();
        if (!$user) {
            \Log::warning("Attempted to save FCM token, but no user is authenticated.");
            return;
        }

        // If the token is already registered to another user, transfer it
        $existing = UserFcmToken::where('token', $token)->first();
        if ($existing) {
            if ($existing->user_id !== $user->id) {
                \Log::info("FCM token transferred from user ID {$existing->user_id} to {$user->id}.");
                $existing->user_id = $user->id;
                $existing->last_used_at = now();
                $existing->save();
            } else {
                $existing->touch();
                $existing->update(['last_used_at' => now()]);
            }
        } else {
            \Log::info("Creating new FCM token record for user ID {$user->id}.");
            UserFcmToken::create([
                'user_id' => $user->id,
                'token' => $token,
                'last_used_at' => now(),
            ]);
        }
    }

    /**
     * Get the FCM token for the authenticated user (latest used token).
     */
    public function getToken(): ?string
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }
        $latest = $user->fcmTokens()->orderBy('last_used_at', 'desc')->first();
        return $latest ? $latest->token : null;
    }

    /**
     * Delete the specified FCM token or all FCM tokens for the authenticated user.
     */
    public function deleteToken(?string $token = null): void
    {
        $user = auth()->user();
        if ($user) {
            if ($token) {
                \Log::info("Deleting specific FCM token for user ID {$user->id}: {$token}");
                $user->fcmTokens()->where('token', $token)->delete();
            } else {
                \Log::info("Deleting all FCM tokens for user ID {$user->id}");
                $user->fcmTokens()->delete();
            }
        }
    }

    /**
     * Check if the authenticated user has any FCM tokens.
     */
    public function hasToken(): bool
    {
        $user = auth()->user();
        return $user ? $user->fcmTokens()->exists() : false;
    }

    /**
     * Send notification to multiple devices.
     */
    public function sendMulticast(array $tokens, array $payload): void
    {
        foreach ($tokens as $token) {
            try {
                $this->send($token, $payload);
            } catch (\Exception $e) {
                \Log::warning("Multicast failed for token {$token}: " . $e->getMessage());
            }
        }
    }

    /**
     * Send notification to a topic.
     */
    public function sendToTopic(string $topic, array $payload): void
    {
        $this->firebaseToken = $this->generateFirebaseToken();
        
        $data = $payload['data'] ?? [];
        $data = array_map('strval', $data);

        $body = [
            'message' => [
                'topic' => $topic,
                'notification' => [
                    'title' => $payload['title'] ?? '',
                    'body' => $payload['body'] ?? '',
                ],
            ],
        ];

        if (!empty($data)) {
            $body['message']['data'] = $data;
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->firebaseToken,
            'Content-Type' => 'application/json',
        ])->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", $body);

        $this->handleResponse($response);
    }

    /**
     * Send data only notification.
     */
    public function sendData(string $token, array $payload): void
    {
        $this->firebaseToken = $this->generateFirebaseToken();
        
        $data = $payload['data'] ?? [];
        $data = array_map('strval', $data);

        $body = [
            'message' => [
                'token' => $token,
                'data' => $data,
            ],
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->firebaseToken,
            'Content-Type' => 'application/json',
        ])->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", $body);

        $this->handleResponse($response, $token);
    }

    /**
     * Send notification with image.
     */
    public function sendWithImage(string $token, array $payload): void
    {
        $this->firebaseToken = $this->generateFirebaseToken();
        
        $data = $payload['data'] ?? [];
        $data = array_map('strval', $data);

        $body = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $payload['title'] ?? '',
                    'body' => $payload['body'] ?? '',
                    'image' => $payload['image'] ?? '',
                ],
            ],
        ];

        if (!empty($data)) {
            $body['message']['data'] = $data;
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '. $this->firebaseToken,
            'Content-Type' => 'application/json',
        ])->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", $body);

        $this->handleResponse($response, $token);
    }

    /**
     * Handle the HTTP response from the FCM API and clean up invalid tokens if needed.
     */
    private function handleResponse(\Illuminate\Http\Client\Response $response, ?string $token = null): void
    {
        if ($response->successful()) {
            if ($token) {
                UserFcmToken::where('token', $token)->update(['last_used_at' => now()]);
            }
            return;
        }

        $status = $response->status();
        $bodyContent = $response->json();
        $errorCode = $bodyContent['error']['details'][0]['errorCode'] ?? null;
        $statusString = $bodyContent['error']['status'] ?? '';

        if ($token && ($status === 404 || $status === 410 || $errorCode === 'UNREGISTERED' || $errorCode === 'INVALID_ARGUMENT' || $statusString === 'NOT_FOUND')) {
            \Log::warning("Removing unregistered or invalid FCM token: {$token}");
            UserFcmToken::where('token', $token)->delete();
        }

        \Log::error('FCM API request failed: ' . json_encode($bodyContent));
        throw new \Exception('FCM API request failed: ' . ($bodyContent['error']['message'] ?? 'Unknown error'));
    }
}