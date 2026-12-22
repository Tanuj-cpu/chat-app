<?php

namespace App\Repositories\Interfaces;

use App\Models\Chat\Conversation;
use App\Models\User;
use Illuminate\Support\Collection;

interface ChatRepositoryInterface
{
    public function getUserConversations(User $user): Collection;

    public function findUserConversationOrFail(User $user, string|int $conversationId): Conversation;

    public function findUserConversationWithDetailsOrFail(User $user, string|int $conversationId): Conversation;

    public function findOrCreateDirectConversation(int $userId, int $recipientId): Conversation;

    public function updateUserStatus(User $user, bool $isOnline, ?int $activeConversationId): void;

    public function countUnreadConversations(User $user): int;

    public function getAvailableUsers(int $excludeUserId): Collection;
}
