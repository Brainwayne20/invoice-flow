<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportsController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| ROOT REDIRECT
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

/*
|--------------------------------------------------------------------------
| PUBLIC CLIENT PORTAL (NO AUTH)
|--------------------------------------------------------------------------
*/

// Public invoice view + payment page
Route::get('/pay/{invoice}', [InvoiceController::class, 'publicShow'])
    ->name('invoices.public.show');

// Stripe webhook (must stay public)
Route::post('/webhooks/stripe', [WebhookController::class, 'stripe']);


/*
|--------------------------------------------------------------------------
| DASHBOARD
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');


/*
|--------------------------------------------------------------------------
| AUTHENTICATED APP ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | INVOICES
    |--------------------------------------------------------------------------
    */

    Route::get('/invoices/create', [InvoiceController::class, 'create'])
        ->name('invoices.create');

    Route::post('/invoices', [InvoiceController::class, 'store'])
        ->name('invoices.store');

    Route::post('/invoices/{invoice}/send', [InvoiceController::class, 'send'])
        ->name('invoices.send');

    Route::get('/invoices/{invoice}/view', [InvoiceController::class, 'view'])
        ->name('invoices.view');

    Route::get('/invoices/{invoice}/track/open', [InvoiceController::class, 'trackOpen'])
        ->name('invoices.track.open');


    /*
    |--------------------------------------------------------------------------
    | PAYMENTS (PHASE 6 CORE)
    |--------------------------------------------------------------------------
    */

    Route::prefix('payments')->group(function () {

        Route::post('/', [PaymentController::class, 'store'])
            ->name('payments.store');

        Route::delete('/{payment}', [PaymentController::class, 'destroy'])
            ->name('payments.destroy');
    });

    Route::get('/invoices/{invoice}/payments', [PaymentController::class, 'index'])
        ->name('payments.index');


    /*
    |--------------------------------------------------------------------------
    | STRIPE (AUTH SIDE — CREATE PAYMENT INTENT)
    |--------------------------------------------------------------------------
    */

    Route::post('/stripe/payment-intent', [PaymentController::class, 'stripeIntent'])
        ->name('stripe.intent');


    /*
    |--------------------------------------------------------------------------
    | REPORTS (PHASE 6 FEATURE)
    |--------------------------------------------------------------------------
    */

    Route::get('/reports', [ReportsController::class, 'index'])
        ->name('reports');


    /*
    |--------------------------------------------------------------------------
    | CLIENTS
    |--------------------------------------------------------------------------
    */

    Route::resource('clients', ClientController::class);


    /*
    |--------------------------------------------------------------------------
    | PROFILE
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy']);
});


/*
|--------------------------------------------------------------------------
| AUTH ROUTES
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';