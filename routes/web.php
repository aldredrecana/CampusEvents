<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventStaffController;
use App\Http\Controllers\ExcuseController;
use App\Http\Controllers\IdStickerController;
use App\Http\Controllers\MasterlistController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : view('welcome');
})->name('home');

// Offline QR page (saved on the phone; the QR key comes from the phone's storage, not from this page)
Route::view('/offline-qr', 'offline-qr')->name('offline-qr');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {

    // Everyone logged in
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');

    // Students
    Route::get('/my-qr', fn () => view('my-qr'))->name('my-qr');
    Route::get('/my-qr/code', [AttendanceController::class, 'myCode'])->middleware('throttle:20,1')->name('my-qr.code');
    Route::post('/my-qr/reset', [AttendanceController::class, 'resetQr'])->middleware('throttle:5,1')->name('my-qr.reset');
    Route::get('/my-attendance', [AttendanceController::class, 'history'])->name('my-attendance');
    Route::post('/events/{event}/excuse', [ExcuseController::class, 'store'])->middleware('throttle:10,1')->name('events.excuse.store');

    // Scanning: the controller allows admin, the event's organizer, or assigned staff
    Route::get('/events/{event}/scan', [AttendanceController::class, 'scan'])->name('events.scan');
    Route::post('/events/{event}/scan', [AttendanceController::class, 'store'])->middleware('throttle:120,1')->name('events.scan.store');
    Route::post('/events/{event}/id-check/confirm', [AttendanceController::class, 'confirmId'])->middleware('throttle:120,1')->name('events.id.confirm');
    Route::post('/events/{event}/id-check/reject', [AttendanceController::class, 'rejectId'])->middleware('throttle:60,1')->name('events.id.reject');

    // Student photos and ID stickers
    Route::get('/users/{user}/photo', [PhotoController::class, 'show'])->name('users.photo');
    Route::post('/profile/photo', [PhotoController::class, 'store'])->middleware('throttle:5,1')->name('profile.photo');
    Route::get('/my-id-sticker', [IdStickerController::class, 'mine'])->name('id-sticker');
    Route::post('/events/{event}/manual', [AttendanceController::class, 'manual'])->middleware('throttle:60,1')->name('events.manual');
    Route::get('/events/{event}/attendees', [AttendanceController::class, 'attendees'])->name('events.attendees');
    Route::delete('/events/{event}/attendances/{attendance}', [AttendanceController::class, 'destroy'])->name('events.attendances.destroy');

    // Admin and organizers: manage events
    Route::middleware('role:admin,organizer')->group(function () {
        Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
        Route::post('/events', [EventController::class, 'store'])->name('events.store');
        Route::get('/events/archived', [EventController::class, 'archived'])->name('events.archived');
        Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
        Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
        Route::patch('/events/{event}/restore', [EventController::class, 'restore'])->withTrashed()->name('events.restore');

        Route::get('/events/{event}/staff', [EventStaffController::class, 'index'])->name('events.staff');
        Route::post('/events/{event}/staff', [EventStaffController::class, 'store'])->name('events.staff.store');
        Route::delete('/events/{event}/staff/{user}', [EventStaffController::class, 'destroy'])->name('events.staff.destroy');

        Route::get('/events/{event}/export', [ReportController::class, 'event'])->name('events.export');
        Route::get('/events/{event}/export', [ReportController::class, 'event'])->name('events.export');
        Route::get('/events/{event}/export', [ReportController::class, 'event'])->name('events.export');
        Route::get('/events/{event}/report', [ReportController::class, 'print'])->name('events.report');
        Route::patch('/events/{event}/excuses/{excuse}', [ExcuseController::class, 'review'])->name('events.excuse.review');
    });

    // Admin only: user management
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/users');
        Route::post('/users/{user}/photo', [PhotoController::class, 'update'])->name('users.photo');
        Route::get('/id-stickers', [IdStickerController::class, 'admin'])->name('id-stickers');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');

        Route::get('/masterlist', [MasterlistController::class, 'index'])->name('masterlist.index');
        Route::post('/masterlist', [MasterlistController::class, 'import'])->name('masterlist.import');
        Route::get('/masterlist/template', [MasterlistController::class, 'template'])->name('masterlist.template');
        Route::get('/masterlist/template', [MasterlistController::class, 'template'])->name('masterlist.template');

        Route::get('/activity', ActivityLogController::class)->name('activity');
    });
});

require __DIR__.'/auth.php';
