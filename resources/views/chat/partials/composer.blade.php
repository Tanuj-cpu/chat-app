<form class="chat-composer"
      id="chatComposerForm"
      data-endpoint="{{ isset($conversation['id']) ? route('chat.messages.store', $conversation['id']) : '' }}">
    @csrf

    <button type="button" class="btn btn-link chat-composer-icon" aria-label="Attach file">
        <i class="bi bi-paperclip"></i>
    </button>

    <textarea
        class="chat-composer-input"
        id="chatComposerInput"
        rows="1"
        placeholder="Type a message…"
        aria-label="Type a message"></textarea>

    <button type="button" class="btn btn-link chat-composer-icon" aria-label="Emoji">
        <i class="bi bi-emoji-smile"></i>
    </button>

    <button type="submit" class="btn btn-primary chat-composer-send" aria-label="Send message" disabled>
        <i class="bi bi-send-fill"></i>
    </button>
</form>