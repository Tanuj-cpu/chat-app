<?php

namespace App\Services;

use App\Events\MessageSeen;
use App\Events\MessageSent;
use App\Events\SystemNotification;
use App\Models\Chat\Conversation;
use App\Models\Chat\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Repositories\Interfaces\ChatRepositoryInterface;
use App\Repositories\Interfaces\MessageRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatService
{
    public function __construct(
        private readonly ChatRepositoryInterface $chatRepository,
        private readonly MessageRepositoryInterface $messageRepository,
        private readonly FirebaseService $firebaseService,
    ) {}

    /**
     * Prepare the data payload for the main chat index view.
     */
    public function getChatIndexData(User $user, ?int $requestedConversationId = null): array
    {
        $conversations = $this->chatRepository->getUserConversations($user);

        $activeConversation = $requestedConversationId
            ? $conversations->firstWhere('id', $requestedConversationId)
            : null;

        if (! $activeConversation) {
            $activeConversation = $conversations->first();
        }

        $activeConversationId = $activeConversation?->id;

        $this->chatRepository->updateUserStatus($user, true, $activeConversationId);

        $formattedConversations = $conversations->map(
            fn (Conversation $conversation) => $this->formatConversation($conversation, $user, $activeConversationId)
        );

        $formattedActiveConversation = $activeConversation
            ? $this->formatConversation($activeConversation, $user, $activeConversationId)
            : null;

        $messages = collect();
        if ($activeConversation) {
            $this->markConversationMessagesAsRead($activeConversation, $user->id);

            $messages = $this->messageRepository->getConversationMessages($activeConversation)->map(
                fn (Message $message) => $this->formatMessage($message, $user->id)
            );
        }

        return [
            'conversations' => $formattedConversations,
            'activeConversation' => $formattedActiveConversation,
            'messages' => $messages,
        ];
    }

    /**
     * Load a single conversation's details and messages.
     */
    public function getConversationData(User $user, string $conversationId): array
    {
        $conversation = $this->chatRepository->findUserConversationWithDetailsOrFail($user, $conversationId);

        $this->chatRepository->updateUserStatus($user, true, (int) $conversationId);
        $this->markConversationMessagesAsRead($conversation, $user->id);

        return [
            'activeConversation' => $this->formatConversation($conversation, $user, $conversation->id),
            'messages' => $this->messageRepository->getConversationMessages($conversation)->map(
                fn (Message $message) => $this->formatMessage($message, $user->id)
            ),
        ];
    }

    /**
     * Persist a new message, broadcast it, and dispatch notifications/FCM push when appropriate.
     */
    public function sendMessage(User $user, string $conversationId, string $body): array
    {
        $conversation = $this->chatRepository->findUserConversationOrFail($user, $conversationId);
        $message = $this->messageRepository->createMessage($conversation, $user->id, $body);

        broadcast(new MessageSent($conversation->id, $message))->toOthers();

        $this->notifyRecipientIfNeeded($conversation, $message, $user->id);

        return $this->formatMessage($message, $user->id);
    }

    /**
     * Update the user's online and active conversation status.
     */
    public function updateUserStatus(User $user, bool $isOnline, ?int $activeConversationId): void
    {
        $this->chatRepository->updateUserStatus($user, $isOnline, $activeConversationId);
    }

    /**
     * Mark unread NewMessageNotification database records for a conversation as read.
     */
    public function markNotificationsAsRead(User $user, int $conversationId): int
    {
        $notifications = $user->unreadNotifications()
            ->where('type', NewMessageNotification::class)
            ->where('data->conversation_id', $conversationId)
            ->get();

        if ($notifications->isNotEmpty()) {
            foreach ($notifications as $notification) {
                $notification->markAsRead();
            }

            broadcast(new SystemNotification(
                $user->id,
                'notifications_read',
                [
                    'conversation_id' => $conversationId,
                    'unread_count' => $user->unreadNotifications()->count(),
                ]
            ))->toOthers();
        }

        return $user->unreadNotifications()->count();
    }

    /**
     * Mark all unread messages from the other participant as read and broadcast updates.
     */
    public function markConversationAsRead(User $user, string $conversationId): int
    {
        $conversation = $this->chatRepository->findUserConversationOrFail($user, $conversationId);
        $changed = $this->markConversationMessagesAsRead($conversation, $user->id);

        $unreadConversationsCount = $this->chatRepository->countUnreadConversations($user);

        if ($changed) {
            broadcast(new MessageSeen($conversation->id, $user->id))->toOthers();
        }

        broadcast(new SystemNotification($user->id, 'chat_read', [
            'conversation_id' => (int) $conversationId,
            'unread_conversations_count' => $unreadConversationsCount,
        ]))->toOthers();

        return $unreadConversationsCount;
    }

    /**
     * Get users available to start a conversation with.
     */
    public function getAvailableUsers(User $user): Collection
    {
        return $this->chatRepository->getAvailableUsers($user->id);
    }

    /**
     * Start or retrieve a direct conversation between the user and recipient.
     */
    public function startConversation(User $user, int $recipientId): Conversation
    {
        return $this->chatRepository->findOrCreateDirectConversation($user->id, $recipientId);
    }

    /**
     * Notify the recipient via database/broadcast notification and FCM push if not actively viewing the chat.
     */
    private function notifyRecipientIfNeeded(Conversation $conversation, Message $message, int $senderId): void
    {
        $recipient = $conversation->participants->firstWhere('id', '!=', $senderId);
        if (! $recipient) {
            return;
        }

        $recipientStatus = $recipient->userStatus;
        $isViewingActiveChat = $recipientStatus
            && $recipientStatus->is_online
            && $recipientStatus->active_conversation_id === $conversation->id;

        if ($isViewingActiveChat) {
            return;
        }

        $recipient->notify(new NewMessageNotification($message));

        $tokens = $recipient->fcmTokens()->pluck('token')->filter()->toArray();
        if (empty($tokens)) {
            return;
        }

        $payload = [
            'title' => $message->user->name,
            'body' => $message->body,
            'data' => [
                'url' => url('/chat?conversation_id=' . $conversation->id),
                'conversation_id' => (string) $conversation->id,
                'sender_name' => $message->user->name,
                'sender_avatar' => $message->user->avatar ? url($message->user->avatar) : '',
                'message_preview' => Str::limit($message->body, 100),
            ],
        ];

        try {
            $this->firebaseService->sendMulticast($tokens, $payload);
        } catch (\Exception $e) {
            Log::error('FCM failed to send during message store: ' . $e->getMessage());
        }
    }

    private function markConversationMessagesAsRead(Conversation $conversation, int $userId): bool
    {
        $recipient = $conversation->participants->firstWhere('id', '!=', $userId);
        if (! $recipient) {
            return false;
        }

        return $this->messageRepository->markUnreadMessagesAsRead($conversation, $recipient->id, $userId);
    }

    private function formatConversation(Conversation $conversation, User $currentUser, ?int $activeId): array
    {
        $recipient = $conversation->participants->firstWhere('id', '!=', $currentUser->id) ?? $currentUser;
        $latestMessage = $this->messageRepository->getLatestMessage($conversation);

        return [
            'id' => $conversation->id,
            'recipient_id' => $recipient->id,
            'name' => $recipient->name,
            'initials' => $this->initials($recipient->name),
            'last_message' => $latestMessage ? $latestMessage->body : 'No messages yet',
            'last_time' => $latestMessage ? $latestMessage->created_at->diffForHumans(null, true, true) : '',
            'unread' => $this->messageRepository->countUnreadFromRecipient($conversation, $recipient->id, $currentUser->id),
            'online' => $recipient->userStatus?->is_online ?? false,
            'active' => $conversation->id === $activeId,
        ];
    }

    private function formatMessage(Message $message, int $userId): array
    {
        $senderName = $message->user->name;

        return [
            'id' => $message->id,
            'from_me' => $message->user_id === $userId,
            'sender' => $senderName,
            'initials' => $this->initials($senderName),
            'body' => $message->body,
            'time' => $message->created_at->format('g:i A'),
            'read' => $this->messageRepository->isReadByOtherParticipant($message),
        ];
    }

    private function initials(string $name): string
    {
        $parts = explode(' ', trim($name));
        $first = substr($parts[0] ?? '', 0, 1);
        $second = isset($parts[1]) ? substr($parts[1] ?? '', 0, 1) : '';

        return strtoupper($first . $second);
    }
}
