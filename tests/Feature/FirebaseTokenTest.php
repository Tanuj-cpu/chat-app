<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FirebaseTokenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_rotation_and_logout_remove_only_the_current_device(): void
    {
        $user = User::factory()->create();
        $user->fcmTokens()->create(['token' => 'other-device']);
        $this->actingAs($user)->postJson('/firebase/token', ['token' => 'first'])->assertOk();
        $this->postJson('/firebase/token', ['token' => 'replacement'])->assertOk();
        $this->assertDatabaseMissing('user_fcm_tokens', ['token' => 'first']);
        $this->assertDatabaseHas('user_fcm_tokens', ['token' => 'replacement', 'user_id' => $user->id]);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertSame('other-device', $user->fcmTokens()->sole()->token);
        Http::assertNothingSent();
    }

    public function test_token_transfer_and_deletion_are_scoped_to_the_authenticated_owner(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $data = ['token' => 'test-device'];
        $this->actingAs($a)->postJson('/firebase/token', $data)->assertOk();
        $this->actingAs($b)->postJson('/firebase/token', $data)->assertOk();
        $this->assertDatabaseCount('user_fcm_tokens', 1);
        $this->actingAs($a)->postJson('/firebase/token/delete', $data)->assertOk();
        $this->assertSame('test-device', $b->fcmTokens()->sole()->token);
        $this->actingAs($b)->postJson('/firebase/token/delete', $data)->assertOk();
        $this->assertDatabaseCount('user_fcm_tokens', 0);
    }

    public function test_registration_validation_and_cleanup_failures_do_not_prevent_logout(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/firebase/token', ['token' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertDatabaseCount('user_fcm_tokens', 0);
        $this->mock(FirebaseService::class)->shouldReceive('deleteToken')->once()->andThrow(new \RuntimeException);
        $this->withSession(['fcm_token' => 'test-device'])->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_missing_credentials_do_not_block_registration_or_logout(): void
    {
        $this->app->useStoragePath(Storage::fake('missing-firebase')->path(''));
        $this->actingAs(User::factory()->create())->postJson('/firebase/token', ['token' => 'test-device'])->assertOk();
        app(FirebaseService::class)->sendMulticast(['test-device'], []);
        Http::assertNothingSent();
        $this->assertDatabaseCount('user_fcm_tokens', 1);
        $this->post('/logout')->assertRedirect('/');
        $this->assertDatabaseCount('user_fcm_tokens', 0);
    }

    public function test_only_explicitly_unregistered_devices_are_pruned(): void
    {
        $disk = Storage::fake('firebase-test');
        $this->app->useStoragePath($disk->path(''));
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $key);
        $disk->put('app/firebase/firebase_credentials.json', json_encode([
            'project_id' => 'offline',
            'client_email' => 'offline@example.test',
            'private_key' => $key,
        ]));
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'fake']),
            'fcm.googleapis.com/*' => Http::sequence()
                ->push(['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]], 404)
                ->push(['error' => ['details' => [['errorCode' => 'INVALID_ARGUMENT']]]], 400)
                ->push(['error' => ['status' => 'NOT_FOUND']], 404),
        ]);
        $user = User::factory()->create();
        $tokens = ['expired', 'bad-payload', 'wrong-project'];
        foreach ($tokens as $token) {
            $user->fcmTokens()->create(compact('token'));
        }

        app(FirebaseService::class)->sendMulticast($tokens, ['data' => ['url' => url('/chat')]]);
        Http::assertSentCount(4);
        $this->assertEqualsCanonicalizing(['bad-payload', 'wrong-project'], $user->fcmTokens()->pluck('token')->all());
        $disk->delete('app/firebase/firebase_credentials.json');
    }
}
