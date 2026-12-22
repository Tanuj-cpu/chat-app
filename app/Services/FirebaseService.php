<?php

namespace App\Services;

use App\Models\UserFcmToken;
use Exception;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FirebaseService
{
    private string $projectId;
    private string $clientEmail;
    private string $privateKey;
    protected ?string $firebaseToken = null;

    private function loadCredentials(): void
    {
        $credentialsPath = storage_path('app/firebase/firebase_credentials.json');

        if (! is_readable($credentialsPath)) {
            throw new RuntimeException("Firebase credentials file not found at: {$credentialsPath}");
        }

        $config = json_decode(file_get_contents($credentialsPath), true);

        foreach (['project_id', 'client_email', 'private_key'] as $field) {
            if (! is_string($config[$field] ?? null) || trim($config[$field]) === '') {
                throw new RuntimeException('Invalid Firebase service account configuration.');
            }
        }

        $this->projectId = $config['project_id'];
        $this->clientEmail = $config['client_email'];
        $this->privateKey = $config['private_key'];
    }

    /**
     * Generate a Firebase OAuth2 access token using the service account.
     */
    public function generateFirebaseToken(): string
    {
        if ($this->firebaseToken) {
            return $this->firebaseToken;
        }

        $this->loadCredentials();
        $now = time();
        $payload = [
            'iss' => $this->clientEmail,
            'sub' => $this->clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $jwt = JWT::encode($payload, $this->privateKey, 'RS256');

        $response = Http::asForm()->post(
            'https://oauth2.googleapis.com/token',
            [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]
        );

        $data = $response->json();
        if (! isset($data['access_token'])) {
            Log::error('FCM Token generation failed: ' . json_encode($data));
            throw new Exception('Failed to generate Firebase OAuth2 token: ' . ($data['error_description'] ?? $data['error'] ?? 'Unknown error'));
        }

        $this->firebaseToken = $data['access_token'];

        return $this->firebaseToken;
    }

    /**
     * Send a notification to a specific FCM token.
     */
    public function send(string $token, array $payload): void
    {
        $message = [
            'token' => $token,
            'notification' => [
                'title' => $payload['title'] ?? '',
                'body' => $payload['body'] ?? '',
            ],
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'sound' => 'default',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ],
            ],
            'apns' => [
                'payload' => [
                    'aps' => [
                        'sound' => 'default',
                        'badge' => 1,
                        'content-available' => 1,
                    ],
                ],
                'headers' => ['apns-priority' => '10'],
            ],
        ];

        $data = $this->normalizeData($payload);
        if (! empty($data)) {
            $message['data'] = $data;
        }

        $this->sendFcmRequest($message, $token);
    }

    /**
     * Save the FCM token for the authenticated user.
     */
    public function saveToken(string $token): void
    {
        $user = auth()->user();
        if (! $user) {
            Log::warning('Attempted to save FCM token, but no user is authenticated.');

            return;
        }

        $existing = UserFcmToken::where('token', $token)->first();
        if ($existing) {
            if ($existing->user_id !== $user->id) {
                Log::info("FCM token transferred from user ID {$existing->user_id} to {$user->id}.");
                $existing->user_id = $user->id;
                $existing->last_used_at = now();
                $existing->save();
            } else {
                $existing->touch();
                $existing->update(['last_used_at' => now()]);
            }
        } else {
            Log::info("Creating new FCM token record for user ID {$user->id}.");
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
        if (! $user) {
            return null;
        }

        $latest = $user->fcmTokens()->orderBy('last_used_at', 'desc')->first();

        return $latest?->token;
    }

    /**
     * Delete the specified FCM token or all FCM tokens for the authenticated user.
     */
    public function deleteToken(?string $token = null): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        if ($token !== null) {
            $user->fcmTokens()->where('token', $token)->delete();
        } else {
            Log::info("Deleting all FCM tokens for user ID {$user->id}");
            $user->fcmTokens()->delete();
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
            } catch (Exception $e) {
                Log::warning('FCM multicast delivery failed.', ['exception_type' => $e::class]);
            }
        }
    }

    /**
     * Send notification to a topic.
     */
    public function sendToTopic(string $topic, array $payload): void
    {
        $message = [
            'topic' => $topic,
            'notification' => [
                'title' => $payload['title'] ?? '',
                'body' => $payload['body'] ?? '',
            ],
        ];

        $data = $this->normalizeData($payload);
        if (! empty($data)) {
            $message['data'] = $data;
        }

        $this->sendFcmRequest($message);
    }

    /**
     * Send data-only notification.
     */
    public function sendData(string $token, array $payload): void
    {
        $this->sendFcmRequest([
            'token' => $token,
            'data' => $this->normalizeData($payload),
        ], $token);
    }

    /**
     * Send notification with image.
     */
    public function sendWithImage(string $token, array $payload): void
    {
        $message = [
            'token' => $token,
            'notification' => [
                'title' => $payload['title'] ?? '',
                'body' => $payload['body'] ?? '',
                'image' => $payload['image'] ?? '',
            ],
        ];

        $data = $this->normalizeData($payload);
        if (! empty($data)) {
            $message['data'] = $data;
        }

        $this->sendFcmRequest($message, $token);
    }

    private function normalizeData(array $payload): array
    {
        return array_map('strval', $payload['data'] ?? []);
    }

    private function sendFcmRequest(array $message, ?string $token = null): void
    {
        // Keep automatic background notifications clickable without a second worker alert.
        $link = $message['data']['url'] ?? '';
        if (isset($message['notification']) && str_starts_with($link, url('/').'/')) {
            $message['webpush']['fcm_options']['link'] = $link;
        }

        $this->firebaseToken = $this->generateFirebaseToken();

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->firebaseToken,
            'Content-Type' => 'application/json',
        ])->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", [
            'message' => $message,
        ]);

        $this->handleResponse($response, $token);
    }

    /**
     * Handle the HTTP response from the FCM API and clean up invalid tokens if needed.
     */
    private function handleResponse(Response $response, ?string $token = null): void
    {
        if ($response->successful()) {
            if ($token) {
                UserFcmToken::where('token', $token)->update(['last_used_at' => now()]);
            }

            return;
        }

        $status = $response->status();
        $bodyContent = $response->json();
        $errorCode = collect($bodyContent['error']['details'] ?? [])->pluck('errorCode')->filter()->first();

        // A generic 404 or INVALID_ARGUMENT can also indicate a project or payload error.
        if ($token && $errorCode === 'UNREGISTERED') {
            UserFcmToken::where('token', $token)->delete();
        }

        Log::error('FCM API request failed.', ['status' => $status, 'code' => $errorCode]);
        throw new Exception('FCM API request failed.');
    }
}
