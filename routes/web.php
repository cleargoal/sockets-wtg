<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('messages')->group(function () {
        Route::post('/send', [MessageController::class, 'send'])
            ->middleware('throttle:60,1')
            ->name('messages.send');
        Route::get('/conversation/{user}', [MessageController::class, 'getConversation'])->name('messages.conversation');
        Route::get('/unread', [MessageController::class, 'getUnread'])->name('messages.unread');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
