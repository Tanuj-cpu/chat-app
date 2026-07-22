<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">

        <!-- Logo -->
        <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">
            {{ config('app.name', 'Chat App') }}
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar -->
        <div class="collapse navbar-collapse" id="mainNavbar">

            <!-- Left Menu -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">

                <li class="nav-item">
                    <a href="{{ route('dashboard') }}"
                       class="nav-link {{ request()->routeIs('dashboard') ? 'active fw-semibold' : '' }}">
                        Dashboard
                    </a>
                </li>

            </ul>

            <!-- Right Menu -->
            <ul class="navbar-nav ms-auto">

                @php
                    $unreadAppCount = auth()->user()->unreadNotifications()
                        ->where('type', '!=', \App\Notifications\NewMessageNotification::class)
                        ->count();
                @endphp

                <!-- Chat -->
                <li class="nav-item me-2">
                    <a href="{{ route('chat.index') }}"
                    class="nav-link position-relative"
                    id="chat-icon-link">
                        <i class="bi bi-chat-dots fs-5"></i>
                        @php
                            $userId = auth()->id();
                            $unreadChatConversationsCount = auth()->user()->conversations()
                                ->whereHas('messages', function ($query) use ($userId) {
                                    $query->where('user_id', '!=', $userId)
                                          ->whereDoesntHave('reads', function ($q) use ($userId) {
                                              $q->where('user_id', $userId);
                                          });
                                })
                                ->count();
                        @endphp
                        <span id="chat-unread-count-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $unreadChatConversationsCount > 0 ? '' : 'd-none' }}">
                            {{ $unreadChatConversationsCount > 99 ? '99+' : $unreadChatConversationsCount }}
                        </span>
                    </a>
                </li>

                <!-- Notifications -->
                <li class="nav-item dropdown me-2">

                    <a class="nav-link position-relative"
                    href="#"
                    id="notificationDropdown"
                    role="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">

                        <i class="bi bi-bell fs-5"></i>

                        <span id="unread-count-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $unreadAppCount > 0 ? '' : 'd-none' }}">
                            {{ $unreadAppCount > 99 ? '99+' : $unreadAppCount }}
                        </span>

                    </a>

                    <ul class="dropdown-menu dropdown-menu-end shadow"
                        id="notification-dropdown-menu"
                        style="width:350px; max-height:450px; overflow-y:auto;">

                        <li class="dropdown-header fw-bold">
                            Notifications
                        </li>

                        <li><hr class="dropdown-divider"></li>

                        <div id="notification-list-container">
                            @php
                                $appNotifications = auth()->user()->notifications()
                                    ->where('type', '!=', \App\Notifications\NewMessageNotification::class)
                                    ->latest()
                                    ->take(5)
                                    ->get();
                            @endphp
                            @forelse($appNotifications as $notification)

                                @php
                                    $data = $notification->data;
                                @endphp

                                <li class="notification-item" data-id="{{ $notification->id }}" data-conversation-id="{{ $data['conversation_id'] ?? '' }}">

                                    <a href="{{ $data['url'] ?? '#' }}"
                                    class="dropdown-item py-2">

                                        <div class="fw-semibold text-wrap">
                                            {{ $data['title'] ?? 'Notification' }}
                                        </div>

                                        <small class="text-muted d-block text-wrap">
                                            {{ $data['message'] ?? '' }}
                                        </small>

                                        <small class="text-muted">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </small>

                                    </a>

                                </li>

                            @empty

                                <li id="no-notifications-item">
                                    <div class="dropdown-item text-center text-muted py-3">
                                        No notifications found.
                                    </div>
                                </li>

                            @endforelse
                        </div>

                        <li><hr class="dropdown-divider"></li>

                        <li>
                            <a href="#"
                            class="dropdown-item text-center fw-semibold">
                                View All Notifications
                            </a>
                        </li>

                    </ul>

                </li>

                <li class="nav-item dropdown">

                    <a class="nav-link dropdown-toggle"
                       href="#"
                       id="userDropdown"
                       role="button"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">

                        <i class="bi bi-person-circle me-1"></i>
                        {{ Auth::user()->name }}
                    </a>

                    <ul class="dropdown-menu dropdown-menu-end">

                        <li>
                            <a class="dropdown-item"
                               href="{{ route('profile.edit') }}">
                                <i class="bi bi-person me-2"></i>
                                Profile
                            </a>
                        </li>

                        <li>
                            <hr class="dropdown-divider">
                        </li>

                        <li>
                            <div class="dropdown-item-text small text-muted">
                                {{ Auth::user()->email }}
                            </div>
                        </li>

                        <li>
                            <hr class="dropdown-divider">
                        </li>

                        <li>

                            <form method="POST"
                                  action="{{ route('logout') }}">
                                @csrf

                                <button type="submit"
                                        class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>
                                    Logout
                                </button>
                            </form>

                        </li>

                    </ul>

                </li>

            </ul>

        </div>

    </div>
</nav>