<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CommunicationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\GuestController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\RoomCategoryController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Hotel CRM API v1
| Version: 1.0.0
| Base URL: /api/v1
|
*/

/*
|--------------------------------------------------------------------------
| Health Check
|--------------------------------------------------------------------------
*/
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'Hotel CRM API',
        'version' => 'v1',
        'timestamp' => now()->toIso8601String(),
    ]);
});

/*
|--------------------------------------------------------------------------
| API Version 1 Routes
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Authentication Routes (Public)
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        // Register new user
        Route::post('/register', [AuthController::class, 'register'])->name('api.v1.auth.register');

        // Login
        Route::post('/login', [AuthController::class, 'login'])->name('api.v1.auth.login');

        // Forgot password
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('api.v1.auth.forgot-password');

        // Reset password
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('api.v1.auth.reset-password');

        // OAuth routes (Passport)
        Route::get('/oauth/authorize', function () {
            return response()->json(['message' => 'OAuth authorization endpoint - use Passport']);
        })->name('api.v1.auth.oauth');
    });

    /*
    |--------------------------------------------------------------------------
    | Authenticated Routes
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum'])->group(function () {

        // Current user routes
        Route::prefix('auth')->group(function () {
            // Get current user
            Route::get('/me', [AuthController::class, 'me'])->name('api.v1.auth.me');

            // Logout
            Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');

            // Refresh token
            Route::post('/refresh-token', [AuthController::class, 'refreshToken'])->name('api.v1.auth.refresh-token');

            // API Keys management
            Route::prefix('api-keys')->group(function () {
                Route::get('/', [AuthController::class, 'listApiKeys'])->name('api.v1.auth.api-keys.index');
                Route::post('/', [AuthController::class, 'createApiKey'])->name('api.v1.auth.api-keys.store');
                Route::delete('/{id}', [AuthController::class, 'revokeApiKey'])->name('api.v1.auth.api-keys.destroy');
            });
        });

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */
        Route::prefix('dashboard')->middleware('permission:dashboard:read')->group(function () {
            Route::get('/stats', [DashboardController::class, 'stats'])->name('api.v1.dashboard.stats');
            Route::get('/occupancy', [DashboardController::class, 'occupancy'])->name('api.v1.dashboard.occupancy');
            Route::get('/revenue', [DashboardController::class, 'revenue'])->name('api.v1.dashboard.revenue');
        });

        /*
        |--------------------------------------------------------------------------
        | Bookings
        |--------------------------------------------------------------------------
        */
        Route::prefix('bookings')->group(function () {
            Route::get('/', [BookingController::class, 'index'])
                ->middleware('permission:booking:read')
                ->name('api.v1.bookings.index');

            Route::post('/', [BookingController::class, 'store'])
                ->middleware('permission:booking:create')
                ->name('api.v1.bookings.store');

            Route::get('/{id}', [BookingController::class, 'show'])
                ->middleware('permission:booking:read')
                ->name('api.v1.bookings.show');

            Route::put('/{id}', [BookingController::class, 'update'])
                ->middleware('permission:booking:update')
                ->name('api.v1.bookings.update');

            Route::delete('/{id}', [BookingController::class, 'destroy'])
                ->middleware('permission:booking:delete')
                ->name('api.v1.bookings.destroy');

            // Booking actions
            Route::post('/{id}/check-in', [BookingController::class, 'checkIn'])
                ->middleware('permission:booking:checkin')
                ->name('api.v1.bookings.check-in');

            Route::post('/{id}/check-out', [BookingController::class, 'checkOut'])
                ->middleware('permission:booking:checkout')
                ->name('api.v1.bookings.check-out');

            Route::post('/{id}/cancel', [BookingController::class, 'cancel'])
                ->middleware('permission:booking:cancel')
                ->name('api.v1.bookings.cancel');

            Route::get('/{id}/status-history', [BookingController::class, 'statusHistory'])
                ->middleware('permission:booking:read')
                ->name('api.v1.bookings.status-history');
        });

        /*
        |--------------------------------------------------------------------------
        | Guests
        |--------------------------------------------------------------------------
        */
        Route::prefix('guests')->group(function () {
            Route::get('/', [GuestController::class, 'index'])
                ->middleware('permission:guest:read')
                ->name('api.v1.guests.index');

            Route::post('/', [GuestController::class, 'store'])
                ->middleware('permission:guest:create')
                ->name('api.v1.guests.store');

            Route::get('/{id}', [GuestController::class, 'show'])
                ->middleware('permission:guest:read')
                ->name('api.v1.guests.show');

            Route::put('/{id}', [GuestController::class, 'update'])
                ->middleware('permission:guest:update')
                ->name('api.v1.guests.update');

            Route::delete('/{id}', [GuestController::class, 'destroy'])
                ->middleware('permission:guest:delete')
                ->name('api.v1.guests.destroy');

            Route::post('/{id}/merge', [GuestController::class, 'merge'])
                ->middleware('permission:guest:merge')
                ->name('api.v1.guests.merge');

            Route::get('/{id}/bookings', [GuestController::class, 'bookings'])
                ->middleware('permission:guest:read')
                ->name('api.v1.guests.bookings');

            Route::get('/{id}/communications', [GuestController::class, 'communications'])
                ->middleware('permission:guest:read')
                ->name('api.v1.guests.communications');
        });

        /*
        |--------------------------------------------------------------------------
        | Rooms
        |--------------------------------------------------------------------------
        */
        Route::prefix('rooms')->group(function () {
            Route::get('/', [RoomController::class, 'index'])
                ->middleware('permission:room:read')
                ->name('api.v1.rooms.index');

            Route::post('/', [RoomController::class, 'store'])
                ->middleware('permission:room:create')
                ->name('api.v1.rooms.store');

            Route::get('/{id}', [RoomController::class, 'show'])
                ->middleware('permission:room:read')
                ->name('api.v1.rooms.show');

            Route::put('/{id}', [RoomController::class, 'update'])
                ->middleware('permission:room:update')
                ->name('api.v1.rooms.update');

            Route::delete('/{id}', [RoomController::class, 'destroy'])
                ->middleware('permission:room:delete')
                ->name('api.v1.rooms.destroy');

            Route::get('/{id}/availability', [RoomController::class, 'availability'])
                ->middleware('permission:room:read')
                ->name('api.v1.rooms.availability');

            Route::post('/{id}/maintenance', [RoomController::class, 'scheduleMaintenance'])
                ->middleware('permission:room:maintenance')
                ->name('api.v1.rooms.maintenance');
        });

        /*
        |--------------------------------------------------------------------------
        | Room Categories
        |--------------------------------------------------------------------------
        */
        Route::prefix('room-categories')->group(function () {
            Route::get('/', [RoomCategoryController::class, 'index'])
                ->middleware('permission:room-category:read')
                ->name('api.v1.room-categories.index');

            Route::post('/', [RoomCategoryController::class, 'store'])
                ->middleware('permission:room-category:create')
                ->name('api.v1.room-categories.store');

            Route::get('/{id}', [RoomCategoryController::class, 'show'])
                ->middleware('permission:room-category:read')
                ->name('api.v1.room-categories.show');

            Route::put('/{id}', [RoomCategoryController::class, 'update'])
                ->middleware('permission:room-category:update')
                ->name('api.v1.room-categories.update');

            Route::delete('/{id}', [RoomCategoryController::class, 'destroy'])
                ->middleware('permission:room-category:delete')
                ->name('api.v1.room-categories.destroy');
        });

        /*
        |--------------------------------------------------------------------------
        | Services
        |--------------------------------------------------------------------------
        */
        Route::prefix('services')->group(function () {
            Route::get('/', [ServiceController::class, 'index'])
                ->middleware('permission:service:read')
                ->name('api.v1.services.index');

            Route::post('/', [ServiceController::class, 'store'])
                ->middleware('permission:service:create')
                ->name('api.v1.services.store');

            Route::get('/{id}', [ServiceController::class, 'show'])
                ->middleware('permission:service:read')
                ->name('api.v1.services.show');

            Route::put('/{id}', [ServiceController::class, 'update'])
                ->middleware('permission:service:update')
                ->name('api.v1.services.update');

            Route::delete('/{id}', [ServiceController::class, 'destroy'])
                ->middleware('permission:service:delete')
                ->name('api.v1.services.destroy');
        });

        /*
        |--------------------------------------------------------------------------
        | Invoices
        |--------------------------------------------------------------------------
        */
        Route::prefix('invoices')->group(function () {
            Route::get('/', [InvoiceController::class, 'index'])
                ->middleware('permission:invoice:read')
                ->name('api.v1.invoices.index');

            Route::post('/', [InvoiceController::class, 'store'])
                ->middleware('permission:invoice:create')
                ->name('api.v1.invoices.store');

            Route::get('/{id}', [InvoiceController::class, 'show'])
                ->middleware('permission:invoice:read')
                ->name('api.v1.invoices.show');

            Route::put('/{id}', [InvoiceController::class, 'update'])
                ->middleware('permission:invoice:update')
                ->name('api.v1.invoices.update');

            Route::delete('/{id}', [InvoiceController::class, 'destroy'])
                ->middleware('permission:invoice:delete')
                ->name('api.v1.invoices.destroy');

            Route::post('/{id}/pay', [InvoiceController::class, 'pay'])
                ->middleware('permission:invoice:pay')
                ->name('api.v1.invoices.pay');

            Route::post('/{id}/refund', [InvoiceController::class, 'refund'])
                ->middleware('permission:invoice:refund')
                ->name('api.v1.invoices.refund');
        });

        /*
        |--------------------------------------------------------------------------
        | Communications
        |--------------------------------------------------------------------------
        */
        Route::prefix('communications')->group(function () {
            Route::get('/', [CommunicationController::class, 'index'])
                ->middleware('permission:communication:read')
                ->name('api.v1.communications.index');

            Route::post('/', [CommunicationController::class, 'store'])
                ->middleware('permission:communication:send')
                ->name('api.v1.communications.store');

            Route::get('/{id}', [CommunicationController::class, 'show'])
                ->middleware('permission:communication:read')
                ->name('api.v1.communications.show');

            Route::delete('/{id}', [CommunicationController::class, 'destroy'])
                ->middleware('permission:communication:delete')
                ->name('api.v1.communications.destroy');

            Route::post('/{id}/send', [CommunicationController::class, 'send'])
                ->middleware('permission:communication:send')
                ->name('api.v1.communications.send');

            // Templates
            Route::prefix('templates')->group(function () {
                Route::get('/', [CommunicationController::class, 'templates'])
                    ->middleware('permission:communication:read')
                    ->name('api.v1.communications.templates.index');

                Route::post('/', [CommunicationController::class, 'storeTemplate'])
                    ->middleware('permission:communication:template')
                    ->name('api.v1.communications.templates.store');
            });
        });

        /*
        |--------------------------------------------------------------------------
        | Reports
        |--------------------------------------------------------------------------
        */
        Route::prefix('reports')->group(function () {
            Route::get('/', [ReportController::class, 'index'])
                ->middleware('permission:report:read')
                ->name('api.v1.reports.index');

            Route::post('/', [ReportController::class, 'generate'])
                ->middleware('permission:report:generate')
                ->name('api.v1.reports.generate');

            Route::get('/{id}', [ReportController::class, 'show'])
                ->middleware('permission:report:read')
                ->name('api.v1.reports.show');

            Route::get('/{id}/download', [ReportController::class, 'download'])
                ->middleware('permission:report:download')
                ->name('api.v1.reports.download');
        });

        /*
        |--------------------------------------------------------------------------
        | Staff
        |--------------------------------------------------------------------------
        */
        Route::prefix('staff')->group(function () {
            Route::get('/', [StaffController::class, 'index'])
                ->middleware('permission:staff:read')
                ->name('api.v1.staff.index');

            Route::post('/', [StaffController::class, 'store'])
                ->middleware('permission:staff:create')
                ->name('api.v1.staff.store');

            Route::get('/{id}', [StaffController::class, 'show'])
                ->middleware('permission:staff:read')
                ->name('api.v1.staff.show');

            Route::put('/{id}', [StaffController::class, 'update'])
                ->middleware('permission:staff:update')
                ->name('api.v1.staff.update');

            Route::delete('/{id}', [StaffController::class, 'destroy'])
                ->middleware('permission:staff:delete')
                ->name('api.v1.staff.destroy');

            Route::get('/{id}/schedule', [StaffController::class, 'schedule'])
                ->middleware('permission:staff:read')
                ->name('api.v1.staff.schedule');
        });

        /*
        |--------------------------------------------------------------------------
        | Users (Admin only for most actions)
        |--------------------------------------------------------------------------
        */
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index'])
                ->middleware('role:admin')
                ->name('api.v1.users.index');

            Route::post('/', [UserController::class, 'store'])
                ->middleware('role:admin')
                ->name('api.v1.users.store');

            Route::get('/{id}', [UserController::class, 'show'])
                ->middleware('permission:user:read')
                ->name('api.v1.users.show');

            Route::put('/{id}', [UserController::class, 'update'])
                ->middleware('permission:user:update')
                ->name('api.v1.users.update');

            Route::delete('/{id}', [UserController::class, 'destroy'])
                ->middleware('role:admin')
                ->name('api.v1.users.destroy');

            Route::post('/{id}/roles', [UserController::class, 'assignRoles'])
                ->middleware('role:admin')
                ->name('api.v1.users.roles.assign');

            Route::post('/{id}/permissions', [UserController::class, 'assignPermissions'])
                ->middleware('role:admin')
                ->name('api.v1.users.permissions.assign');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Graceful API Mode
    |--------------------------------------------------------------------------
    | When graceful=true parameter is passed, responses return raw data
    | without the standard wrapper for easier integration with other systems
    */
    Route::middleware(['graceful'])->group(function () {
        // This is handled by ForceJson middleware
    });
});

/*
|--------------------------------------------------------------------------
| Rate Limiting Configuration
|--------------------------------------------------------------------------
| Default: 60 requests per minute for authenticated users
| Extended: 300 requests per minute for specific endpoints
| Webhooks: 100 requests per minute
*/
Route::middleware('throttle:api')->group(function () {
    // Rate limited routes
});

/*
|--------------------------------------------------------------------------
| API Documentation
|--------------------------------------------------------------------------
*/
Route::get('/v1/docs', function () {
    return response()->json([
        'message' => 'API Documentation available at /docs/api/openapi.yaml',
        'openapi' => '/docs/api/openapi.yaml',
        'swagger' => '/docs/api/swagger',
    ]);
})->name('api.v1.docs');