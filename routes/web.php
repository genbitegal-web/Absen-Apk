<?php

use App\Http\Controllers\AttendanceHistoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/{event}/ticket', [EventController::class, 'showTicket'])->name('events.ticket');
    Route::post('/events/{event}/attend', [EventController::class, 'recordAttendance'])->name('events.attend');
    Route::get('/history', [AttendanceHistoryController::class, 'index'])->name('attendance.history');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/users/{user}/avatar', [ProfileController::class, 'showAvatar'])->name('users.avatar');

    Route::middleware('role:admin_korwil,admin_komisariat,admin_divisi,admin_kementerian')->group(function () {
        Route::post('/events', [EventController::class, 'store'])->name('events.store');
        Route::get('/manage', [EventController::class, 'manage'])->name('events.manage');
        Route::get('/manage/events/{event}/scan', [EventController::class, 'showScanner'])->name('events.scan');
        Route::post('/manage/events/{event}/scan', [EventController::class, 'scanQr'])->name('events.scan.store');
        Route::get('/manage/events/{event}/recap', [EventController::class, 'recap'])->name('events.recap');
        Route::get('/manage/events/{event}/export', [EventController::class, 'exportCsv'])->name('events.export');
        Route::get('/manage/attendances/{attendance}/proof', [EventController::class, 'showProof'])->name('events.proof');
        Route::patch('/events/{event}/toggle-status', [EventController::class, 'toggleStatus'])->name('events.toggle-status');
        Route::patch('/events/{event}/refresh-token', [EventController::class, 'refreshToken'])->name('events.refresh-token');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.update-role');
    });
});
