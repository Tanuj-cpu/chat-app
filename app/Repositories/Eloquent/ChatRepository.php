<?php

namespace App\Repositories\Eloquent;

use App\Models\Chat\Conversation;
use App\Models\User;
use App\Repositories\Interfaces\ChatRepositoryInterface;
use Illuminate\Support\Collection;

class ChatRepository implements ChatRepositoryInterface
{
    public function getUserConversations(User $user): Collection
    {
        $conversations = $user->conversations()
            ->with(['participants.userStatus', 'messages.user'])
            ->get();

        return $conversations->sortByDesc(function (Conversation $conversation) {
            $latest = $conversation->messages->sortByDesc('created_at')->first();

            return $latest ? $latest->created_at : $conversation->created_at;
        })->values();
    }

    public function findUserConversationOrFail(User $user, string|int $conversationId): Conversation
    {
        return $user->conversations()->findOrFail($conversationId);
    }

    public function findUserConversationWithDetailsOrFail(User $user, string|int $conversationId): Conversation
    {
        return $user->conversations()
            ->with(['participants.userStatus', 'messages.user'])
            ->findOrFail($conversationId);
    }

    public function findOrCreateDirectConversation(int $userId, int $recipientId): Conversation
    {
        $conversation = Conversation::whereHas('participants', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->whereHas('participants', function ($query) use ($recipientId) {
            $query->where('user_id', $recipientId);
        })->first();

        if (! $conversation) {
            $conversation = Conversation::create();
            $conversation->participants()->attach([$userId, $recipientId]);
        }

        return $conversation;
    }

    public function updateUserStatus(User $user, bool $isOnline, ?int $activeConversationId): void
    {
        $user->userStatus()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'is_online' => $isOnline,
                'active_conversation_id' => $activeConversationId,
                'last_active_at' => now(),
            ]
        );
    }

    public function countUnreadConversations(User $user): int
    {
        $userId = $user->id;

        return $user->conversations()
            ->whereHas('messages', function ($query) use ($userId) {
                $query->where('user_id', '!=', $userId)
                    ->whereDoesntHave('reads', function ($q) use ($userId) {
                        $q->where('user_id', $userId);
                    });
            })
            ->count();
    }

    public function getAvailableUsers(int $excludeUserId): Collection
    {
        return User::where('id', '!=', $excludeUserId)
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();
    }
}
