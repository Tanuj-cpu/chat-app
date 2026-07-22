<x-app-layout>

    <x-slot:head>
        <link rel="stylesheet" href="{{ asset('assets/css/chat/chat.css') }}">
    </x-slot:head>

    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Messages</h2>

            <button type="button" id="newChatBtn" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#newChatModal">
                <i class="bi bi-plus-lg"></i>
                <span>New chat</span>
            </button>
        </div>
    </x-slot>

    <div class="chat-app card border-0 shadow-sm overflow-hidden">
        <div class="chat-wrapper" id="chatWrapper">

            @include('chat.partials.sidebar', ['conversations' => $conversations])

            @include('chat.partials.chat-window', [
                'activeConversation' => $activeConversation,
                'messages' => $messages,
            ])

        </div>
    </div>

    <!-- New Chat Modal -->
    <div class="modal fade" id="newChatModal" tabindex="-1" aria-labelledby="newChatModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content text-dark">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="newChatModalLabel">Start New Conversation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="list-group list-group-flush" id="eligibleUsersList">
                        <div class="text-center py-4 text-muted">
                            <div class="spinner-border spinner-border-sm mb-2" role="status"></div>
                            <div>Loading users...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-slot:scripts>
        <script src="{{ asset('assets/js/chat/chat.js') }}"></script>
    </x-slot:scripts>

</x-app-layout>