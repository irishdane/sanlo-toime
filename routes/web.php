<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DtrEntryController;
use App\Http\Controllers\HeadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ScholarAdminController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

// Everyone lands on the right page for their role.
Route::get('/', function () {
    $user = auth()->user();

    return redirect()->route($user && $user->isStaff() ? 'team.index' : 'dashboard');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    // At most 5 new accounts per minute from one device, to stop bots.
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

// Any signed-in person.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password')->middleware('throttle:6,1');

    // Owner, or a head/coordinator who may view that scholar.
    Route::get('/uploads/{upload}', [UploadController::class, 'show'])->name('uploads.show');
});

// Scholars.
Route::middleware(['auth', 'role:scholar'])->group(function () {
    Route::get('/schedule', [ScheduleController::class, 'edit'])->name('schedule.edit');
    Route::put('/schedule', [ScheduleController::class, 'update'])->name('schedule.update');
});

// Scholars, once their weekly schedule and section are set.
Route::middleware(['auth', 'role:scholar', 'schedule.set'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/dtr/new', [DtrEntryController::class, 'create'])->name('entries.create');
    Route::post('/dtr', [DtrEntryController::class, 'store'])->name('entries.store');
    Route::post('/dtr/read', [DtrEntryController::class, 'read'])->name('entries.read')->middleware('throttle:6,1');
    Route::get('/dtr/{entry}/edit', [DtrEntryController::class, 'edit'])->name('entries.edit');
    Route::put('/dtr/{entry}', [DtrEntryController::class, 'update'])->name('entries.update');
    Route::post('/dtr/{entry}/duty', [DtrEntryController::class, 'addDuty'])->name('entries.add-duty');
    Route::delete('/dtr/{entry}', [DtrEntryController::class, 'destroy'])->name('entries.destroy');

    Route::delete('/uploads/{upload}', [UploadController::class, 'destroy'])->name('uploads.destroy');
});

// Head librarians and the coordinator: view only.
Route::middleware(['auth', 'role:head,coordinator'])->group(function () {
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::get('/team/scholars/{scholar}', [TeamController::class, 'show'])->name('team.scholar');
    Route::post('/team/scholars/{scholar}/confirm', [TeamController::class, 'confirm'])->name('team.confirm');
    Route::post('/team/scholars/{scholar}/decline', [TeamController::class, 'decline'])->name('team.decline');
});

// Coordinator only: manage scholar and head librarian accounts.
Route::middleware(['auth', 'role:coordinator'])->group(function () {
    Route::put('/team/scholars/{scholar}', [ScholarAdminController::class, 'update'])->name('scholars.update');
    Route::post('/team/scholars/{scholar}/archive', [ScholarAdminController::class, 'archive'])->name('scholars.archive');
    Route::post('/team/scholars/{scholar}/restore', [ScholarAdminController::class, 'restore'])->name('scholars.restore');
    Route::delete('/team/scholars/{scholar}', [ScholarAdminController::class, 'destroy'])->name('scholars.destroy');

    Route::get('/heads', [HeadController::class, 'index'])->name('heads.index');
    Route::post('/heads', [HeadController::class, 'store'])->name('heads.store');
    Route::put('/heads/{head}', [HeadController::class, 'update'])->name('heads.update');
    Route::post('/heads/{head}/archive', [HeadController::class, 'archive'])->name('heads.archive');
    Route::post('/heads/{head}/restore', [HeadController::class, 'restore'])->name('heads.restore');
    Route::delete('/heads/{head}', [HeadController::class, 'destroy'])->name('heads.destroy');
});
