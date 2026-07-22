<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Chat\ChatController;

Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/users', [ChatController::class, 'users'])->name('chat.users');
    Route::post('/chat/conversations', [ChatController::class, 'startConversation'])->name('chat.conversations.start');
    Route::post('/chat/status', [ChatController::class, 'updateStatus'])->name('chat.status.update');
    Route::post('/chat/notifications/read', [ChatController::class, 'markNotificationsAsRead'])->name('chat.notifications.read');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'store'])->name('chat.messages.store');
    Route::post('/chat/{conversation}/read', [ChatController::class, 'markAsRead'])->name('chat.messages.read');
});