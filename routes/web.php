<?php

use App\Http\Controllers\Admin\AdminAboutController;
use App\Http\Controllers\Admin\AdminIntegrationController;
use App\Http\Controllers\Admin\AdminLoginLogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\OdometerReadingController;
use App\Http\Controllers\PlateLookupController;
use App\Http\Controllers\ServiceAttachmentController;
use App\Http\Controllers\ServiceEventController;
use App\Http\Controllers\ServiceIngestionController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WorkshopController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Vehicles
    Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
    Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
    Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
    Route::get('/vehicles/{vehicle}/photo', [VehicleController::class, 'photo'])->name('vehicles.photo');
    Route::get('/vehicles/{vehicle}/dossier', [VehicleController::class, 'dossier'])->name('vehicles.dossier');
    Route::get('/vehicles/{vehicle}/compliance.ics', [VehicleController::class, 'exportIcs'])->name('vehicles.ics');

    // NZ Plate Lookup (Hybrid Free)
    Route::post('/plate-lookup', [PlateLookupController::class, 'lookup'])->name('plate-lookup.lookup');
    Route::post('/plate-lookup/parse-text', [PlateLookupController::class, 'parseText'])->name('plate-lookup.parse-text');
    Route::post('/plate-lookup/parse-image', [PlateLookupController::class, 'parseImage'])->name('plate-lookup.parse-image');

    // Odometer Readings
    Route::post('/vehicles/{vehicle}/odometer', [OdometerReadingController::class, 'store'])->name('odometer.store');
    Route::post('/vehicles/{vehicle}/odometer/import', [OdometerReadingController::class, 'bulkImport'])->name('odometer.import');
    Route::delete('/odometer/{reading}', [OdometerReadingController::class, 'destroy'])->name('odometer.destroy');

    // Service Events
    Route::get('/vehicles/{vehicle}/service-events/create', [ServiceEventController::class, 'create'])->name('service-events.create');
    Route::post('/vehicles/{vehicle}/service-events', [ServiceEventController::class, 'store'])->name('service-events.store');
    Route::get('/service-events/{serviceEvent}', [ServiceEventController::class, 'show'])->name('service-events.show');
    Route::get('/service-events/{serviceEvent}/edit', [ServiceEventController::class, 'edit'])->name('service-events.edit');
    Route::put('/service-events/{serviceEvent}', [ServiceEventController::class, 'update'])->name('service-events.update');
    Route::patch('/service-events/{serviceEvent}/recommendations', [ServiceEventController::class, 'toggleRecommendation'])->name('service-events.toggle-recommendation');
    Route::delete('/service-events/{serviceEvent}', [ServiceEventController::class, 'destroy'])->name('service-events.destroy');

    // Service Attachments
    Route::post('/service-events/{serviceEvent}/attachments', [ServiceAttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/attachments/{attachment}', [ServiceAttachmentController::class, 'show'])->name('attachments.show');
    Route::get('/attachments/{attachment}/thumbnail', [ServiceAttachmentController::class, 'thumbnail'])->name('attachments.thumbnail');
    Route::delete('/attachments/{attachment}', [ServiceAttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Maintenance Schedules
    Route::post('/vehicles/{vehicle}/schedules', [MaintenanceScheduleController::class, 'store'])->name('schedules.store');
    Route::put('/schedules/{schedule}', [MaintenanceScheduleController::class, 'update'])->name('schedules.update');
    Route::post('/schedules/{schedule}/complete', [MaintenanceScheduleController::class, 'markCompleted'])->name('schedules.complete');
    Route::delete('/schedules/{schedule}', [MaintenanceScheduleController::class, 'destroy'])->name('schedules.destroy');

    // Workshops
    Route::get('/workshops', [WorkshopController::class, 'index'])->name('workshops.index');
    Route::post('/workshops', [WorkshopController::class, 'store'])->name('workshops.store');
    Route::put('/workshops/{workshop}', [WorkshopController::class, 'update'])->name('workshops.update');
    Route::delete('/workshops/{workshop}', [WorkshopController::class, 'destroy'])->name('workshops.destroy');

    // AI Photo/Invoice/Logbook Ingestions
    Route::get('/ingestions', [ServiceIngestionController::class, 'index'])->name('ingestions.index');
    Route::post('/ingestions', [ServiceIngestionController::class, 'store'])->name('ingestions.store');
    Route::get('/ingestions/{ingestion}', [ServiceIngestionController::class, 'show'])->name('ingestions.show');
    Route::get('/ingestions/{ingestion}/poll', [ServiceIngestionController::class, 'poll'])->name('ingestions.poll');
    Route::get('/ingestions/{ingestion}/files/{index}', [ServiceIngestionController::class, 'sourceFile'])->name('ingestions.source-file');
    Route::post('/ingestions/{ingestion}/retry', [ServiceIngestionController::class, 'retry'])->name('ingestions.retry');
    Route::post('/ingestions/{ingestion}/commit', [ServiceIngestionController::class, 'commit'])->name('ingestions.commit');
    Route::delete('/ingestions/{ingestion}', [ServiceIngestionController::class, 'destroy'])->name('ingestions.destroy');

    // Admin Routes
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.users.index'))->name('index');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/toggle-admin', [AdminUserController::class, 'toggleAdmin'])->name('users.toggle-admin');
        Route::patch('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::get('/login-logs', [AdminLoginLogController::class, 'index'])->name('login-logs.index');
        Route::get('/integrations', [AdminIntegrationController::class, 'index'])->name('integrations.index');
        Route::post('/integrations/carjam/oauth/start', [AdminIntegrationController::class, 'startOAuth'])->name('integrations.carjam.oauth-start');
        Route::get('/integrations/carjam/oauth/callback', [AdminIntegrationController::class, 'oauthCallback'])->name('integrations.carjam.callback');
        Route::post('/integrations/carjam/credentials', [AdminIntegrationController::class, 'saveCredentials'])->name('integrations.carjam.credentials');
        Route::post('/integrations/carjam/test', [AdminIntegrationController::class, 'test'])->name('integrations.carjam.test');
        Route::delete('/integrations/carjam', [AdminIntegrationController::class, 'disconnect'])->name('integrations.carjam.disconnect');
        Route::get('/about', [AdminAboutController::class, 'index'])->name('about');
    });
});
