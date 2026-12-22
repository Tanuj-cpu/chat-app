# Laravel Chat Demo

A real-time one-to-one chat application built with Laravel 12, Laravel Reverb WebSockets, and Firebase Cloud Messaging (FCM) push notifications.

## Features

- Authentication and profile management (Laravel Breeze, slug-based public profile view)
- Real-time messaging over WebSockets (Laravel Reverb + Laravel Echo)
- Read receipts and unread conversation counters
- User online presence and active conversation tracking
- Database + broadcast in-app notifications (`NewMessageNotification`, `NewNotification`)
- Web push notifications via Firebase Cloud Messaging (HTTP v1 API + service worker)
- Multi-tab notification and read-state synchronization (`SystemNotification`)

## Technology Stack

- **Backend:** PHP `^8.2`, Laravel `^12.0`, Laravel Breeze `^2.4`, Laravel Reverb `^1.10`, `firebase/php-jwt` `^7.1`
- **Frontend:** Vite `^7.0.7`, Bootstrap `^5.3.8`, Bootstrap Icons, Alpine.js, Axios, Laravel Echo + `pusher-js`, Firebase JS SDK `^12.16.0`
- **Database:** SQLite (default local setup; configurable via `.env`)
- **Testing & Tooling:** PHPUnit `^11.5`, Laravel Pint `^1.24`, Laravel Pail `^1.2.2`

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

Or run the bundled setup script:

```bash
composer setup
```

## Environment Configuration

Configure the following in `.env`:

- **App & Database:** `APP_NAME`, `APP_URL`, `DB_CONNECTION`, `DB_DATABASE` (defaults to `database/database.sqlite`).
- **Broadcasting (Reverb):** `BROADCAST_CONNECTION=reverb`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` (and matching `VITE_REVERB_*` variables).
- **Firebase Cloud Messaging:** Place your Firebase service account JSON at `storage/app/firebase/firebase_credentials.json` (git-ignored). Ensure the frontend Firebase config in `resources/js/firebase.js` and `public/firebase-messaging-sw.js` matches your project.

## Running the Application

Start the full local development stack (HTTP server, queue listener, Pail log tailer, Vite, and Reverb WebSocket server):

```bash
composer dev
```

Or run Reverb standalone in a separate terminal if needed:

```bash
php artisan reverb:start
```

Run tests:

```bash
composer test
```

## Folder Structure

```text
app/
├── Broadcast/                  # Broadcast channel authorization classes
│   ├── ChatChannel.php
│   ├── NotificationChannel.php
│   └── PresenceChannel.php
├── Channels/
│   └── FirebaseChannel.php     # Custom Laravel notification channel for FCM
├── Events/
│   ├── MessageSeen.php
│   ├── MessageSent.php
│   └── SystemNotification.php
├── Helpers/
│   └── helpers.php             # Global helper functions (autoloaded)
├── Http/
│   ├── Controllers/
│   │   ├── Auth/               # Breeze authentication controllers
│   │   ├── Chat/
│   │   │   └── ChatController.php
│   │   ├── Notification/
│   │   │   └── PushNotificationController.php
│   │   ├── FirebaseController.php
│   │   └── ProfileController.php
│   └── Requests/               # Form Request validation classes
├── Models/
│   ├── Chat/
│   │   ├── Conversation.php
│   │   ├── ConversationUser.php
│   │   ├── Message.php
│   │   ├── MessageRead.php
│   │   └── UserStatus.php
│   ├── User.php
│   └── UserFcmToken.php
├── Notifications/
│   ├── NewMessageNotification.php
│   └── NewNotification.php
├── Providers/
│   └── AppServiceProvider.php  # Repository interface bindings
├── Repositories/
│   ├── Eloquent/
│   │   ├── ChatRepository.php
│   │   └── MessageRepository.php
│   └── Interfaces/
│       ├── ChatRepositoryInterface.php
│       └── MessageRepositoryInterface.php
├── Services/
│   ├── ChatService.php         # Chat business logic, broadcasting & notifications
│   └── FirebaseService.php     # FCM OAuth2 JWT & HTTP v1 push messaging
└── View/Components/            # Blade layout components
routes/
├── auth.php                    # Authentication routes
├── channels.php                # Broadcast channel routes
├── chat.php                    # Chat endpoints
├── console.php                 # Artisan console routes
└── web.php                     # Core web, profile & notification routes
```

## Key Modules & Responsibilities

- **`ChatController`** (`app/Http/Controllers/Chat/ChatController.php`): Validates HTTP requests and returns Blade views or JSON responses by delegating to `ChatService`.
- **`ChatService`** (`app/Services/ChatService.php`): Orchestrates conversation loading, message creation, read-receipt transitions, formatting, event broadcasting, and notification/FCM dispatch.
- **`ChatRepository` & `MessageRepository`** (`app/Repositories/`): Encapsulate Eloquent queries for conversations, user statuses, unread counts, messages, and read receipts, bound via interfaces in `AppServiceProvider`.
- **`FirebaseService`** (`app/Services/FirebaseService.php`): Generates RS256 OAuth2 tokens from the service account credentials, manages `UserFcmToken` records, and sends single, multicast, topic, data-only, and image FCM push notifications with automatic invalid-token cleanup.
- **`Broadcast/` channels** (`app/Broadcast/`): Authorize `private-chat.{conversationId}`, `presence-online`, and `private-user.{id}` subscriptions.

## Security Notes

- Always configure your production web server's document root to `public/` so `.env`, `storage/`, and `composer.json` are never publicly accessible.
- Never commit `storage/app/firebase/firebase_credentials.json` or `.env`.
