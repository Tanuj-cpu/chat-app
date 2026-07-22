<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\Chat\Conversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Display the chat index (list of conversations + active thread).
     */
    public function index(Request $request)
    {
        $userId = auth()->id();
        
        // Get all conversations of the user with participants and messages
        $conversations = auth()->user()->conversations()->with(['participants.userStatus', 'messages.user'])->get();

        // Sort by latest message date or conversation creation date
        $conversations = $conversations->sortByDesc(function ($c) {
            $latest = $c->messages()->latest()->first();
            return $latest ? $latest->created_at : $c->created_at;
        });

        // Determine active conversation
        $activeConversation = null;
        if ($request->has('conversation_id')) {
            $activeConversation = $conversations->firstWhere('id', (int) $request->conversation_id);
        }
        
        if (!$activeConversation) {
            $activeConversation = $conversations->first();
        }

        $activeConversationId = $activeConversation ? $activeConversation->id : null;

        // Update current user's active conversation status in DB
        auth()->user()->userStatus()->updateOrCreate(
            ['user_id' => $userId],
            [
                'active_conversation_id' => $activeConversationId,
                'is_online' => true,
                'last_active_at' => now(),
            ]
        );

        // Format all conversations
        $formattedConversations = $conversations->map(function ($c) use ($userId, $activeConversationId) {
            return $this->formatConversation($c, $userId, $activeConversationId);
        });

        $formattedActiveConversation = $activeConversation 
            ? $this->formatConversation($activeConversation, $userId, $activeConversationId) 
            : null;

        // Fetch messages for active conversation
        $messages = collect();
        if ($activeConversation) {
            // Mark messages as read when loading the conversation
            $this->markConversationMessagesAsRead($activeConversation, $userId);

            $messages = $activeConversation->messages()
                ->with('user')
                ->oldest()
                ->get()
                ->map(function ($m) use ($userId) {
                    return $this->formatMessage($m, $userId);
                });
        }

        return view('chat.index', [
            'conversations' => $formattedConversations,
            'activeConversation' => $formattedActiveConversation,
            'messages' => $messages,
        ]);
    }

    /**
     * Show a single conversation's messages (AJAX-driven conversation switching).
     */
    public function show(Request $request, string $conversationId)
    {
        $userId = auth()->id();
        $conversation = auth()->user()->conversations()
            ->with(['participants.userStatus', 'messages.user'])
            ->findOrFail($conversationId);

        // Update current user's active conversation status in DB
        auth()->user()->userStatus()->updateOrCreate(
            ['user_id' => $userId],
            [
                'active_conversation_id' => (int) $conversationId,
                'is_online' => true,
                'last_active_at' => now(),
            ]
        );

        // Mark messages as read
        $this->markConversationMessagesAsRead($conversation, $userId);

        $formattedActiveConversation = $this->formatConversation($conversation, $userId, $conversation->id);

        $messages = $conversation->messages()
            ->with('user')
            ->oldest()
            ->get()
            ->map(function ($m) use ($userId) {
                return $this->formatMessage($m, $userId);
            });

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('chat.partials.chat-window', [
                    'activeConversation' => $formattedActiveConversation,
                    'messages' => $messages,
                ])->render(),
            ]);
        }

        // Fallback for non-AJAX requests
        return redirect()->route('chat.index', ['conversation_id' => $conversationId]);
    }

    /**
     * Store a new message in the conversation.
     */
    public function store(Request $request, string $conversationId)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $userId = auth()->id();
        $conversation = auth()->user()->conversations()->findOrFail($conversationId);

        $message = $conversation->messages()->create([
            'user_id' => $userId,
            'body' => $data['body'],
        ]);

        // Broadcast MessageSent event
        broadcast(new \App\Events\MessageSent($conversation->id, $message))->toOthers();

        // Check recipient status
        $recipient = $conversation->participants->firstWhere('id', '!=', $userId);
        if ($recipient) {
            $recipientStatus = $recipient->userStatus;
            
            $isViewingActiveChat = $recipientStatus 
                && $recipientStatus->is_online 
                && $recipientStatus->active_conversation_id === $conversation->id;

            // 1. Dispatch real-time Broadcast/Database notification if recipient is NOT actively viewing the chat
            if (!$isViewingActiveChat) {
                $recipient->notify(new \App\Notifications\NewMessageNotification($message));
            }

            // 2. Dispatch FCM Push notification if completely offline or elsewhere
            $isOfflineOrElsewhere = !$recipientStatus 
                || !$recipientStatus->is_online 
                || $recipientStatus->active_conversation_id !== $conversation->id;

            if ($isOfflineOrElsewhere) {
                $tokens = $recipient->fcmTokens()->pluck('token')->filter()->toArray();
                if (!empty($tokens)) {
                    $firebaseService = app(\App\Services\FirebaseService::class);
                    $payload = [
                        'title' => $message->user->name,
                        'body' => $message->body,
                        'data' => [
                            'url' => url('/chat?conversation_id=' . $conversation->id),
                            'conversation_id' => (string) $conversation->id,
                            'sender_name' => $message->user->name,
                            'sender_avatar' => $message->user->avatar ? url($message->user->avatar) : '',
                            'message_preview' => Str::limit($message->body, 100),
                        ]
                    ];
                    
                    try {
                        $firebaseService->sendMulticast($tokens, $payload);
                    } catch (\Exception $e) {
                        \Log::error("FCM failed to send during message store: " . $e->getMessage());
                    }
                }
            }
        }

        return response()->json([
            'message' => $this->formatMessage($message, $userId)
        ]);
    }

    /**
     * Update user online and active conversation status.
     */
    public function updateStatus(Request $request)
    {
        $data = $request->validate([
            'is_online' => 'required|boolean',
            'active_conversation_id' => 'nullable|integer',
        ]);

        auth()->user()->userStatus()->updateOrCreate(
            ['user_id' => auth()->id()],
            [
                'is_online' => $data['is_online'],
                'active_conversation_id' => $data['active_conversation_id'],
                'last_active_at' => now(),
            ]
        );

        return response()->json(['success' => true]);
    }

    /**
     * Mark chat message notifications for a conversation as read.
     */
    public function markNotificationsAsRead(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|integer',
        ]);

        $userId = auth()->id();
        $conversationId = (int) $request->conversation_id;

        // Find unread database notifications of type NewMessageNotification for this conversation
        $notifications = auth()->user()->unreadNotifications()
            ->where('type', \App\Notifications\NewMessageNotification::class)
            ->where('data->conversation_id', $conversationId)
            ->get();

        if ($notifications->isNotEmpty()) {
            foreach ($notifications as $notification) {
                $notification->markAsRead();
            }

            // Broadcast SystemNotification event to sync other tabs in real time
            broadcast(new \App\Events\SystemNotification(
                $userId,
                'notifications_read',
                [
                    'conversation_id' => $conversationId,
                    'unread_count' => auth()->user()->unreadNotifications()->count()
                ]
            ))->toOthers();
        }

        return response()->json([
            'success' => true,
            'unread_count' => auth()->user()->unreadNotifications()->count()
        ]);
    }

    /**
     * Mark all unread messages from recipient in the conversation as read.
     */
    public function markAsRead(string $conversationId)
    {
        $userId = auth()->id();
        $conversation = auth()->user()->conversations()->findOrFail($conversationId);

        $changed = $this->markConversationMessagesAsRead($conversation, $userId);

        // Calculate current unread conversations count
        $unreadChatConversationsCount = auth()->user()->conversations()
            ->whereHas('messages', function ($query) use ($userId) {
                $query->where('user_id', '!=', $userId)
                      ->whereDoesntHave('reads', function ($q) use ($userId) {
                          $q->where('user_id', $userId);
                      });
            })
            ->count();

        if ($changed) {
            broadcast(new \App\Events\MessageSeen($conversation->id, $userId))->toOthers();
        }

        // Broadcast SystemNotification event to sync other tabs
        broadcast(new \App\Events\SystemNotification($userId, 'chat_read', [
            'conversation_id' => (int) $conversationId,
            'unread_conversations_count' => $unreadChatConversationsCount
        ]))->toOthers();

        return response()->json([
            'success' => true,
            'unread_conversations_count' => $unreadChatConversationsCount
        ]);
    }

    /**
     * Get list of other users available to start a conversation.
     */
    public function users()
    {
        $userId = auth()->id();
        $users = User::where('id', '!=', $userId)
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        return response()->json($users);
    }

    /**
     * Start/retrieve a conversation with a specific user.
     */
    public function startConversation(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id|not_in:' . auth()->id(),
        ]);

        $recipientId = (int) $request->user_id;
        $userId = auth()->id();

        // Check if conversation already exists between the two users
        $conversation = Conversation::whereHas('participants', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->whereHas('participants', function ($query) use ($recipientId) {
            $query->where('user_id', $recipientId);
        })->first();

        if (!$conversation) {
            // Create conversation
            $conversation = Conversation::create();
            // Attach both users
            $conversation->participants()->attach([$userId, $recipientId]);
        }

        return response()->json([
            'conversation_id' => $conversation->id,
        ]);
    }

    /**
     * Helper to mark messages as read.
     */
    private function markConversationMessagesAsRead($conversation, $userId): bool
    {
        $recipient = $conversation->participants->firstWhere('id', '!=', $userId);
        if (!$recipient) {
            return false;
        }

        // Get unread messages sent by recipient to current user
        $unreadMessages = $conversation->messages()
            ->where('user_id', $recipient->id)
            ->whereDoesntHave('reads', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->get();

        if ($unreadMessages->isEmpty()) {
            return false;
        }

        foreach ($unreadMessages as $message) {
            $message->reads()->updateOrCreate(
                ['user_id' => $userId],
                ['read_at' => now()]
            );
        }

        return true;
    }

    /**
     * Format conversation data for array output.
     */
    private function formatConversation($conversation, $userId, $activeId): array
    {
        $recipient = $conversation->participants->firstWhere('id', '!=', $userId) ?? auth()->user();
        $latestMessage = $conversation->messages()->latest()->first();

        // Count unread messages from recipient to current user
        $unreadCount = $conversation->messages()
            ->where('user_id', $recipient->id)
            ->whereDoesntHave('reads', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->count();

        return [
            'id' => $conversation->id,
            'recipient_id' => $recipient->id,
            'name' => $recipient->name,
            'initials' => $this->initials($recipient->name),
            'last_message' => $latestMessage ? $latestMessage->body : 'No messages yet',
            'last_time' => $latestMessage ? $latestMessage->created_at->diffForHumans(null, true, true) : '',
            'unread' => $unreadCount,
            'online' => $recipient->userStatus?->is_online ?? false,
            'active' => $conversation->id === $activeId,
        ];
    }

    /**
     * Format message data for array output.
     */
    private function formatMessage($message, $userId): array
    {
        $fromMe = $message->user_id === $userId;
        $senderName = $message->user->name;

        // Check if read by the other participant
        $isRead = $message->reads()
            ->where('user_id', '!=', $message->user_id)
            ->whereNotNull('read_at')
            ->exists();

        return [
            'id' => $message->id,
            'from_me' => $fromMe,
            'sender' => $senderName,
            'initials' => $this->initials($senderName),
            'body' => $message->body,
            'time' => $message->created_at->format('g:i A'),
            'read' => $isRead,
        ];
    }

    /**
     * Get initials of a name.
     */
    private function initials(string $name): string
    {
        $parts = explode(' ', trim($name));
        $first = substr($parts[0] ?? '', 0, 1);
        $second = isset($parts[1]) ? substr($parts[1] ?? '', 0, 1) : '';
        return strtoupper($first . $second);
    }
}
