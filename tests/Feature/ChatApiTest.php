<?php

namespace Tests\Feature;

use App\Models\Chat\Conversation;
use App\Models\Chat\Message;
use App\Models\User;
use App\Notifications\NewNotification;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
        $this->mock(FirebaseService::class);
    }

    private function direct(User $first, User $second): Conversation
    {
        $conversation = Conversation::create();
        $conversation->participants()->attach([$first->id, $second->id]);

        return $conversation;
    }

    public function test_guests_cannot_use_chat_or_notification_endpoints(): void
    {
        foreach (['/chat', '/chat/1', '/chat/users', '/dashboard', '/notifications/users'] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
        foreach (['/chat/conversations', '/chat/1/messages', '/chat/1/read', '/chat/notifications/read',
            '/notifications/send', '/firebase/token', '/firebase/token/delete'] as $url) {
            $this->postJson($url)->assertUnauthorized();
        }
    }

    public function test_direct_conversation_is_reused_in_both_directions(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $id = $this->actingAs($a)->postJson('/chat/conversations', ['user_id' => $b->id])
            ->assertOk()->json('conversation_id');
        $this->assertEqualsCanonicalizing([$a->id, $b->id], Conversation::findOrFail($id)->participants->modelKeys());
        $this->actingAs($b)->postJson('/chat/conversations', ['user_id' => $a->id])
            ->assertOk()->assertJsonPath('conversation_id', $id);
        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_invalid_participants_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach ([null, $user->id, 99999, [$user->id], 'invalid'] as $id) {
            $this->postJson('/chat/conversations', ['user_id' => $id])
                ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        }
        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_message_is_stored_in_the_requested_thread_and_notifies_only_recipient(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $thread = $this->direct($a, $b);
        $b->fcmTokens()->create(['token' => 'fake-device']);
        $this->mock(FirebaseService::class)->shouldReceive('sendMulticast')->once()
            ->withArgs(fn ($tokens, $payload) => $tokens === ['fake-device'] && $payload['body'] === 'Hello');
        $id = $this->actingAs($a)->postJson("/chat/$thread->id/messages", ['body' => 'Hello', 'user_id' => $b->id])
            ->assertOk()->assertJsonPath('message.from_me', true)->assertJsonPath('message.read', false)
            ->json('message.id');
        $message = Message::findOrFail($id);
        $this->assertSame('Hello', $message->body);
        $this->assertTrue($message->conversation->is($thread));
        $this->assertTrue($message->user->is($a));
        $this->assertSame($id, $b->unreadNotifications->sole()->data['message_id']);
        $this->assertEmpty($a->notifications);
    }

    public function test_invalid_messages_are_rejected(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $thread = $this->direct($a, $b);
        $this->actingAs($a);
        foreach ([null, '   ', [], 123, str_repeat('a', 2001)] as $body) {
            $this->postJson("/chat/$thread->id/messages", compact('body'))
                ->assertUnprocessable()->assertJsonValidationErrors('body');
        }
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_outsider_cannot_view_send_or_mark_messages_read(): void
    {
        [$a, $b, $other] = User::factory()->count(3)->create();
        $thread = $this->direct($a, $b);
        $thread->messages()->create(['user_id' => $a->id, 'body' => 'Private']);
        $this->actingAs($other)->getJson("/chat/$thread->id")->assertNotFound();
        $this->postJson("/chat/$thread->id/messages", ['body' => 'Injected'])->assertNotFound();
        $this->postJson("/chat/$thread->id/read")->assertNotFound();
        $this->assertDatabaseCount('messages', 1);
        $this->assertDatabaseCount('message_reads', 0);
    }

    public function test_only_incoming_messages_in_selected_thread_get_a_single_read_receipt(): void
    {
        [$a, $b, $c] = User::factory()->count(3)->create();
        $thread = $this->direct($a, $b);
        $incoming = $thread->messages()->create(['user_id' => $a->id, 'body' => 'Hi']);
        $thread->messages()->create(['user_id' => $b->id, 'body' => 'Reply']);
        $this->direct($b, $c)->messages()->create(['user_id' => $c->id, 'body' => 'Other']);
        $this->actingAs($b);
        for ($i = 0; $i < 2; $i++) {
            $this->postJson("/chat/$thread->id/read")->assertOk()->assertJsonPath('unread_conversations_count', 1);
        }
        $this->assertDatabaseCount('message_reads', 1);
        $receipt = $incoming->reads()->sole();
        $this->assertSame($b->id, $receipt->user_id);
        $this->assertNotNull($receipt->read_at);
    }

    public function test_dashboard_lists_only_the_authenticated_users_app_notifications(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $a->notify(new NewNotification(['title' => 'First notice', 'user_id' => $a->id]));
        $b->notify(new NewNotification(['title' => 'Second notice', 'user_id' => $b->id]));
        $this->actingAs($a)->get("/dashboard?user_id=$b->id")->assertOk()
            ->assertSee('First notice')->assertDontSee('Second notice');
    }

    public function test_marking_chat_notifications_read_is_scoped_to_owner_and_conversation(): void
    {
        [$a, $b, $c] = User::factory()->count(3)->create();
        $thread = $this->direct($a, $b);
        $other = $this->direct($b, $c);
        $this->actingAs($a)->postJson("/chat/$thread->id/messages", ['body' => 'Hi'])->assertOk();
        $this->actingAs($c)->postJson("/chat/$other->id/messages", ['body' => 'Other'])->assertOk();
        $url = '/chat/notifications/read';
        $this->postJson($url, ['conversation_id' => $thread->id, 'user_id' => $b->id])
            ->assertOk()->assertJsonPath('unread_count', 0);
        $this->assertCount(2, $b->unreadNotifications()->get());
        $this->actingAs($b)->postJson($url, ['conversation_id' => $thread->id])
            ->assertOk()->assertJsonPath('unread_count', 1);
        $this->assertSame($other->id, $b->unreadNotifications()->sole()->data['conversation_id']);
        $this->assertSame($thread->id, $b->readNotifications()->sole()->data['conversation_id']);
    }
}
