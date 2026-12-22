<?php

namespace App\Repositories\Interfaces;

use App\Models\Chat\Conversation;
use App\Models\Chat\Message;
use Illuminate\Support\Collection;

interface MessageRepositoryInterface
{
    public function getConversationMessages(Conversation $conversation): Collection;

    public function getLatestMessage(Conversation $conversation): ?Message;

    public function createMessage(Conversation $conversation, int $userId, string $body): Message;

    public function countUnreadFromRecipient(Conversation $conversation, int $recipientId, int $readerId): int;

    public function isReadByOtherParticipant(Message $message): bool;

    public function markUnreadMessagesAsRead(Conversation $conversation, int $recipientId, int $readerId): bool;
}
