<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Lecturer;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicDashboardController::class)->name('home');
Route::get('/schedule', [RoomController::class, 'schedule'])->name('schedule');
Route::get('/display', [RoomController::class, 'display'])->name('display');
Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/r/{token}', [RoomController::class, 'scan'])->name('rooms.scan');
Route::get('/qr/{token}', [RoomController::class, 'qrImage'])->name('rooms.qr');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::middleware('verified')->group(function (): void {
        Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        Route::prefix('student')->name('student.')->middleware('role:student')->group(function (): void {
            Route::get('/dashboard', Student\DashboardController::class)->name('dashboard');
            Route::post('/booking-requests', [Student\BookingRequestController::class, 'store'])->name('booking-requests.store');
            Route::get('/requests/{bookingRequest}', [Student\BookingRequestController::class, 'show'])->name('requests.show');
            Route::post('/requests/{bookingRequest}/withdraw', [Student\BookingRequestController::class, 'withdraw'])->name('requests.withdraw');
        });

        Route::prefix('lecturer')->name('lecturer.')->middleware('role:lecturer')->group(function (): void {
            Route::get('/dashboard', Lecturer\DashboardController::class)->name('dashboard');
            Route::post('/bookings', [Lecturer\BookingController::class, 'store'])->name('bookings.store');
            Route::get('/bookings/{booking}', [Lecturer\BookingController::class, 'show'])->name('bookings.show');
            Route::post('/bookings/{booking}/check-in', [Lecturer\BookingController::class, 'checkIn'])->name('bookings.check-in');
            Route::post('/bookings/{booking}/cancel', [Lecturer\BookingController::class, 'cancel'])->name('bookings.cancel');
        });

        Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
            Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

            Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
            Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
            Route::post('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
            Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

            Route::get('/rooms', [Admin\RoomController::class, 'index'])->name('rooms.index');
            Route::get('/rooms/create', [Admin\RoomController::class, 'create'])->name('rooms.create');
            Route::post('/rooms', [Admin\RoomController::class, 'store'])->name('rooms.store');
            Route::get('/rooms/{room}', [Admin\RoomController::class, 'show'])->name('rooms.show');
            Route::get('/rooms/{room}/edit', [Admin\RoomController::class, 'edit'])->name('rooms.edit');
            Route::put('/rooms/{room}', [Admin\RoomController::class, 'update'])->name('rooms.update');
            Route::post('/rooms/{room}/archive', [Admin\RoomController::class, 'archive'])->name('rooms.archive');
            Route::post('/rooms/{room}/restore', [Admin\RoomController::class, 'restore'])->name('rooms.restore');
            Route::delete('/rooms/{room}', [Admin\RoomController::class, 'destroy'])->name('rooms.destroy');
            Route::get('/rooms/{room}/qr', [Admin\RoomController::class, 'qr'])->name('rooms.qr');
            Route::get('/rooms/{room}/history', [Admin\RoomController::class, 'history'])->name('rooms.history');

            Route::get('/academic/programs', [Admin\StudyProgramController::class, 'index'])->name('programs.index');
            Route::post('/academic/programs', [Admin\StudyProgramController::class, 'store'])->name('programs.store');
            Route::put('/academic/programs/{program}', [Admin\StudyProgramController::class, 'update'])->name('programs.update');
            Route::delete('/academic/programs/{program}', [Admin\StudyProgramController::class, 'destroy'])->name('programs.destroy');

            Route::get('/academic/classes', [Admin\ClassroomController::class, 'index'])->name('classes.index');
            Route::post('/academic/classes', [Admin\ClassroomController::class, 'store'])->name('classes.store');
            Route::put('/academic/classes/{classroom}', [Admin\ClassroomController::class, 'update'])->name('classes.update');
            Route::delete('/academic/classes/{classroom}', [Admin\ClassroomController::class, 'destroy'])->name('classes.destroy');

            Route::get('/academic/courses', [Admin\CourseController::class, 'index'])->name('courses.index');
            Route::post('/academic/courses', [Admin\CourseController::class, 'store'])->name('courses.store');
            Route::put('/academic/courses/{course}', [Admin\CourseController::class, 'update'])->name('courses.update');
            Route::delete('/academic/courses/{course}', [Admin\CourseController::class, 'destroy'])->name('courses.destroy');

            Route::get('/academic/years', [Admin\AcademicYearController::class, 'index'])->name('years.index');
            Route::post('/academic/years', [Admin\AcademicYearController::class, 'store'])->name('years.store');
            Route::put('/academic/years/{academicYear}', [Admin\AcademicYearController::class, 'update'])->name('years.update');
            Route::delete('/academic/years/{academicYear}', [Admin\AcademicYearController::class, 'destroy'])->name('years.destroy');

            Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
            Route::post('/bookings/{booking}/cancel', [Admin\BookingController::class, 'cancel'])->name('bookings.cancel');

            Route::get('/requests', [Admin\BookingRequestController::class, 'index'])->name('requests.index');
            Route::get('/requests/{bookingRequest}', [Admin\BookingRequestController::class, 'show'])->name('requests.show');
            Route::post('/requests/{bookingRequest}/cancel', [Admin\BookingRequestController::class, 'cancel'])->name('requests.cancel');

            Route::get('/special-events', [Admin\SpecialEventController::class, 'index'])->name('special-events.index');
            Route::get('/special-events/create', [Admin\SpecialEventController::class, 'create'])->name('special-events.create');
            Route::post('/special-events', [Admin\SpecialEventController::class, 'store'])->name('special-events.store');
            Route::get('/special-events/{specialEvent}/edit', [Admin\SpecialEventController::class, 'edit'])->name('special-events.edit');
            Route::put('/special-events/{specialEvent}', [Admin\SpecialEventController::class, 'update'])->name('special-events.update');
            Route::post('/special-events/{specialEvent}/cancel', [Admin\SpecialEventController::class, 'cancel'])->name('special-events.cancel');
            Route::delete('/special-events/{specialEvent}', [Admin\SpecialEventController::class, 'destroy'])->name('special-events.destroy');

            Route::get('/devices', [Admin\IotDeviceController::class, 'index'])->name('devices.index');
            Route::post('/devices', [Admin\IotDeviceController::class, 'store'])->name('devices.store');
            Route::put('/devices/{device}', [Admin\IotDeviceController::class, 'update'])->name('devices.update');
            Route::post('/devices/{device}/regenerate', [Admin\IotDeviceController::class, 'regenerate'])->name('devices.regenerate');
            Route::delete('/devices/{device}', [Admin\IotDeviceController::class, 'destroy'])->name('devices.destroy');

            Route::get('/audit-logs', [Admin\AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        });
    });
});
