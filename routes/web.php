<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\FirebaseController;

use App\Http\Controllers\Notification\PushNotificationController;

require __DIR__.'/auth.php';

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile/{user:slug}', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/chat.php';

Route::middleware('auth')->group(function () {

    Route::post('/firebase/token',[FirebaseController::class,'saveToken']);
    Route::post('/firebase/token/delete',[FirebaseController::class,'deleteToken']);

});


Route::middleware('auth')->group(function () {
    Route::get('/notifications/users', [PushNotificationController::class, 'users'])->name('notifications.users');
    Route::post('/notifications/send', [PushNotificationController::class, 'send'])->name('notifications.send');
});
