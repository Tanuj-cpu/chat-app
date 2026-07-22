<section class="chat-window" id="chatWindow">

    <header class="chat-window-header">
        <button type="button" class="btn btn-link chat-back-btn d-lg-none" id="chatBackBtn" aria-label="Back to conversations">
            <i class="bi bi-arrow-left fs-5"></i>
        </button>

        <span class="chat-avatar">
            {{ $activeConversation['initials'] ?? '?' }}
            @if ($activeConversation['online'] ?? false)
                <span class="chat-avatar-status" aria-label="Online"></span>
            @endif
        </span>

        <div class="chat-window-title">
            <h6 class="mb-0">{{ $activeConversation['name'] ?? 'Select a conversation' }}</h6>
            <small class="text-muted">
                @if ($activeConversation['online'] ?? false)
                    <span class="chat-typing">online</span>
                @else
                    last seen recently
                @endif
            </small>
        </div>

        <div class="chat-window-actions ms-auto d-none d-sm-flex">
            <button type="button" class="btn btn-link" aria-label="Call">
                <i class="bi bi-telephone"></i>
            </button>
            <button type="button" class="btn btn-link" aria-label="More options">
                <i class="bi bi-three-dots-vertical"></i>
            </button>
        </div>
    </header>

    <div class="chat-message-list" id="chatMessageList">
        @foreach ($messages as $message)
            @include('chat.partials.message-bubble', ['message' => $message])
        @endforeach
    </div>

    <!-- Typing Indicator Bar (displayed just above the composer) -->
    <div class="chat-typing-indicator-bar d-none px-3 py-1 d-flex align-items-center" id="chatTypingIndicatorBar" style="font-size: 0.85rem; color: var(--chat-primary); background: var(--chat-panel-bg);">
        <span id="chatTypingText" class="fw-semibold"></span>&nbsp;is typing
        <div class="typing ms-1" aria-label="Typing">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>

    @include('chat.partials.composer', ['conversation' => $activeConversation])

</section>