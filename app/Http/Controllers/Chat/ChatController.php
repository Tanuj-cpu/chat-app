<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chatService,
    ) {}

    /**
     * Display the chat index (list of conversations + active thread).
     */
    public function index(Request $request): View
    {
        $requestedId = $request->has('conversation_id') ? (int) $request->conversation_id : null;

        return view('chat.index', $this->chatService->getChatIndexData($request->user(), $requestedId));
    }

    /**
     * Show a single conversation's messages (AJAX-driven conversation switching).
     */
    public function show(Request $request, string $conversationId): JsonResponse|RedirectResponse
    {
        $data = $this->chatService->getConversationData($request->user(), $conversationId);

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('chat.partials.chat-window', $data)->render(),
            ]);
        }

        return redirect()->route('chat.index', ['conversation_id' => $conversationId]);
    }

    /**
     * Store a new message in the conversation.
     */
    public function store(Request $request, string $conversationId): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        return response()->json([
            'message' => $this->chatService->sendMessage($request->user(), $conversationId, $data['body']),
        ]);
    }

    /**
     * Update user online and active conversation status.
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'is_online' => 'required|boolean',
            'active_conversation_id' => 'nullable|integer',
        ]);

        $this->chatService->updateUserStatus(
            $request->user(),
            $data['is_online'],
            $data['active_conversation_id']
        );

        return response()->json(['success' => true]);
    }

    /**
     * Mark chat message notifications for a conversation as read.
     */
    public function markNotificationsAsRead(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'required|integer',
        ]);

        $unreadCount = $this->chatService->markNotificationsAsRead(
            $request->user(),
            (int) $request->conversation_id
        );

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark all unread messages from recipient in the conversation as read.
     */
    public function markAsRead(Request $request, string $conversationId): JsonResponse
    {
        $unreadConversationsCount = $this->chatService->markConversationAsRead(
            $request->user(),
            $conversationId
        );

        return response()->json([
            'success' => true,
            'unread_conversations_count' => $unreadConversationsCount,
        ]);
    }

    /**
     * Get list of other users available to start a conversation.
     */
    public function users(Request $request): JsonResponse
    {
        return response()->json($this->chatService->getAvailableUsers($request->user()));
    }

    /**
     * Start/retrieve a conversation with a specific user.
     */
    public function startConversation(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id|not_in:' . $request->user()->id,
        ]);

        $conversation = $this->chatService->startConversation(
            $request->user(),
            (int) $request->user_id
        );

        return response()->json([
            'conversation_id' => $conversation->id,
        ]);
    }
}
