<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DtrEntryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    // At most 5 new accounts per minute from one device, to stop bots.
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/schedule', [ScheduleController::class, 'edit'])->name('schedule.edit');
    Route::put('/schedule', [ScheduleController::class, 'update'])->name('schedule.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update']);
});

// Pages that need the weekly schedule to be set first.
Route::middleware(['auth', 'schedule.set'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/dtr/new', [DtrEntryController::class, 'create'])->name('entries.create');
    Route::post('/dtr', [DtrEntryController::class, 'store'])->name('entries.store');
    Route::post('/dtr/read', [DtrEntryController::class, 'read'])->name('entries.read')->middleware('throttle:6,1');
    Route::get('/dtr/{entry}/edit', [DtrEntryController::class, 'edit'])->name('entries.edit');
    Route::put('/dtr/{entry}', [DtrEntryController::class, 'update'])->name('entries.update');
    Route::delete('/dtr/{entry}', [DtrEntryController::class, 'destroy'])->name('entries.destroy');

    Route::get('/uploads/{upload}', [UploadController::class, 'show'])->name('uploads.show');
    Route::delete('/uploads/{upload}', [UploadController::class, 'destroy'])->name('uploads.destroy');
});
