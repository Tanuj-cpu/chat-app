<div class="chat-message {{ $message['from_me'] ? 'chat-message-out' : 'chat-message-in' }}">
    @if (!$message['from_me'])
        <span class="chat-avatar chat-avatar-sm">{{ $message['initials'] }}</span>
    @endif

    <div class="chat-bubble">
        <p class="chat-bubble-text mb-0">{{ $message['body'] }}</p>
        <span class="chat-bubble-time">
            {{ $message['time'] }}
            @if ($message['from_me'])
                <i class="bi {{ $message['read'] ? 'bi-check2-all text-primary' : 'bi-check2' }} ms-1 read-status-icon" title="{{ $message['read'] ? 'Read' : 'Sent' }}"></i>
            @endif
        </span>
    </div>
</div>