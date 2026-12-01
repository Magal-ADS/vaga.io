<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmergencyContactsController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\ExemptionController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentReceiptController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\RegistrationPhotoController;
use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\PublicEventController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Middleware\ResolveAdminOrganization;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicHomeController::class)->name('home');
Route::get('/e/{slug}', [PublicEventController::class, 'show'])->name('events.show');
Route::get('/e/{slug}/inscricao', [PublicRegistrationController::class, 'create'])->name('events.registration');
Route::post('/e/{slug}/inscricao', [PublicRegistrationController::class, 'store'])->middleware('throttle:5,1')->name('events.registration.store');
Route::get('/e/{slug}/inscricao/concluida/{code}', [PublicRegistrationController::class, 'confirmation'])->name('events.registration.confirmation');
Route::get('/e/{slug}/acompanhar', [PublicTrackingController::class, 'create'])->name('events.tracking');
Route::post('/e/{slug}/acompanhar', [PublicTrackingController::class, 'lookup'])->middleware('throttle:10,1')->name('events.tracking.lookup');
Route::get('/o/{organizationSlug}', PublicHomeController::class)->name('organizations.home');
Route::get('/o/{organizationSlug}/e/{slug}', [PublicEventController::class, 'showForOrganization'])->name('organizations.events.show');
Route::get('/o/{organizationSlug}/e/{slug}/inscricao', [PublicRegistrationController::class, 'createForOrganization'])->name('organizations.events.registration');
Route::post('/o/{organizationSlug}/e/{slug}/inscricao', [PublicRegistrationController::class, 'storeForOrganization'])->middleware('throttle:5,1')->name('organizations.events.registration.store');
Route::get('/o/{organizationSlug}/e/{slug}/inscricao/concluida/{code}', [PublicRegistrationController::class, 'confirmationForOrganization'])->name('organizations.events.registration.confirmation');
Route::get('/o/{organizationSlug}/e/{slug}/acompanhar', [PublicTrackingController::class, 'createForOrganization'])->name('organizations.events.tracking');
Route::post('/o/{organizationSlug}/e/{slug}/acompanhar', [PublicTrackingController::class, 'lookupForOrganization'])->middleware('throttle:10,1')->name('organizations.events.tracking.lookup');

Route::prefix('admin')->middleware(ResolveAdminOrganization::class)->group(function (): void {
    Route::get('login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('login', [AdminSessionController::class, 'store'])->middleware('throttle:10,1')->name('admin.login.store');

    Route::middleware('auth')->group(function (): void {
        Route::get('dashboard', DashboardController::class)->name('admin.dashboard');
        Route::get('users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::get('users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
        Route::post('users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->name('admin.users.edit');
        Route::put('users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        Route::post('users/{user}/restore', [AdminUserController::class, 'restore'])->name('admin.users.restore');
        Route::get('events', [EventController::class, 'index'])->name('admin.events.index');
        Route::get('events/create', [EventController::class, 'create'])->name('admin.events.create');
        Route::post('events', [EventController::class, 'store'])->name('admin.events.store');
        Route::get('events/{event}', [EventController::class, 'show'])->name('admin.events.show');
        Route::get('events/{event}/edit', [EventController::class, 'edit'])->name('admin.events.edit');
        Route::put('events/{event}', [EventController::class, 'update'])->name('admin.events.update');
        Route::delete('events/{event}', [EventController::class, 'destroy'])->name('admin.events.destroy');
        Route::get('registrations', [RegistrationController::class, 'index'])->name('admin.registrations.index');
        Route::get('emergency-contacts', EmergencyContactsController::class)->name('admin.emergency-contacts');
        Route::get('exemptions', ExemptionController::class)->name('admin.exemptions.index');
        Route::get('registrations/{registration}', [RegistrationController::class, 'show'])->name('admin.registrations.show');
        Route::get('registrations/{registration}/photos/{photo}', RegistrationPhotoController::class)->name('admin.registrations.photos.show');
        Route::post('registrations/{registration}/payments/{payment}', [PaymentController::class, 'update'])->name('admin.registrations.payments.update');
        Route::get('registrations/{registration}/payments/{payment}/receipt', PaymentReceiptController::class)->name('admin.registrations.payments.receipt');
        Route::post('logout', [AdminSessionController::class, 'destroy'])->name('admin.logout');
    });
});
