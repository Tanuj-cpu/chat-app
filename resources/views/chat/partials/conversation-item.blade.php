@php
    $isActive = $conversation['active'] ?? false;
@endphp

<button type="button"
        class="conversation-item {{ $isActive ? 'active' : '' }}"
        data-id="{{ $conversation['id'] }}"
        data-recipient-id="{{ $conversation['recipient_id'] ?? '' }}"
        data-name="{{ $conversation['name'] }}"
        data-initials="{{ $conversation['initials'] }}">

    <span class="chat-avatar">
        {{ $conversation['initials'] }}
        @if ($conversation['online'])
            <span class="chat-avatar-status" aria-label="Online"></span>
        @endif
    </span>

    <span class="conversation-item-body">
        <span class="conversation-item-top">
            <span class="conversation-name">{{ $conversation['name'] }}</span>
            <span class="conversation-time">{{ $conversation['last_time'] }}</span>
        </span>
        <span class="conversation-item-bottom">
            <span class="conversation-preview">{{ $conversation['last_message'] }}</span>
            @if ($conversation['unread'] > 0)
                <span class="badge rounded-pill chat-unread-badge">{{ $conversation['unread'] }}</span>
            @endif
        </span>
    </span>
</button>