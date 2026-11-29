<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Middleware\ResolveAdminOrganization;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicHomeController::class)->name('home');

Route::prefix('admin')->middleware(ResolveAdminOrganization::class)->group(function (): void {
    Route::get('login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('login', [AdminSessionController::class, 'store'])->middleware('throttle:10,1')->name('admin.login.store');

    Route::middleware('auth')->group(function (): void {
        Route::get('dashboard', DashboardController::class)->name('admin.dashboard');
        Route::get('events', [EventController::class, 'index'])->name('admin.events.index');
        Route::get('events/{event}', [EventController::class, 'show'])->name('admin.events.show');
        Route::get('registrations', [RegistrationController::class, 'index'])->name('admin.registrations.index');
        Route::get('registrations/{registration}', [RegistrationController::class, 'show'])->name('admin.registrations.show');
        Route::post('logout', [AdminSessionController::class, 'destroy'])->name('admin.logout');
    });
});
