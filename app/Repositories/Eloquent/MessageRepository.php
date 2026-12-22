<?php

namespace App\Repositories\Eloquent;

use App\Models\Chat\Conversation;
use App\Models\Chat\Message;
use App\Repositories\Interfaces\MessageRepositoryInterface;
use Illuminate\Support\Collection;

class MessageRepository implements MessageRepositoryInterface
{
    public function getConversationMessages(Conversation $conversation): Collection
    {
        return $conversation->messages()
            ->with('user')
            ->oldest()
            ->get();
    }

    public function getLatestMessage(Conversation $conversation): ?Message
    {
        return $conversation->messages()->latest()->first();
    }

    public function createMessage(Conversation $conversation, int $userId, string $body): Message
    {
        return $conversation->messages()->create([
            'user_id' => $userId,
            'body' => $body,
        ]);
    }

    public function countUnreadFromRecipient(Conversation $conversation, int $recipientId, int $readerId): int
    {
        return $conversation->messages()
            ->where('user_id', $recipientId)
            ->whereDoesntHave('reads', function ($query) use ($readerId) {
                $query->where('user_id', $readerId);
            })
            ->count();
    }

    public function isReadByOtherParticipant(Message $message): bool
    {
        return $message->reads()
            ->where('user_id', '!=', $message->user_id)
            ->whereNotNull('read_at')
            ->exists();
    }

    public function markUnreadMessagesAsRead(Conversation $conversation, int $recipientId, int $readerId): bool
    {
        $unreadMessages = $conversation->messages()
            ->where('user_id', $recipientId)
            ->whereDoesntHave('reads', function ($query) use ($readerId) {
                $query->where('user_id', $readerId);
            })
            ->get();

        if ($unreadMessages->isEmpty()) {
            return false;
        }

        foreach ($unreadMessages as $message) {
            $message->reads()->updateOrCreate(
                ['user_id' => $readerId],
                ['read_at' => now()]
            );
        }

        return true;
    }
}
