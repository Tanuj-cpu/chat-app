<aside class="chat-sidebar" id="chatSidebar">
    <div class="chat-sidebar-header">
        <div class="input-group input-group-sm chat-search">
            <span class="input-group-text bg-transparent border-end-0">
                <i class="bi bi-search text-muted"></i>
            </span>
            <input type="text"
                   class="form-control border-start-0 ps-0"
                   id="conversationSearch"
                   placeholder="Search conversations…"
                   aria-label="Search conversations">
        </div>
    </div>

    <div class="chat-conversation-list" id="conversationList">
        @forelse ($conversations as $conversation)
            @include('chat.partials.conversation-item', ['conversation' => $conversation])
        @empty
            <p class="text-muted text-center small mt-4">No conversations yet.</p>
        @endforelse
    </div>
</aside>