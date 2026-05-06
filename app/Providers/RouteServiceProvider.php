<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Models\Invoice;
use App\Models\Client;
use App\Models\Payment;
use App\Models\Expense;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->bindTenantModels();
    }

    /**
     * 🔒 SaaS Tenant Route Model Binding
     */
    private function bindTenantModels(): void
    {
        /*
        |--------------------------------------------------------------------------
        | INVOICE BINDING (COMPANY ISOLATION)
        |--------------------------------------------------------------------------
        */
        Route::bind('invoice', function ($value) {
            return Invoice::where('id', $value)
                ->where('company_id', auth()->user()->company_id)
                ->firstOrFail();
        });

        /*
        |--------------------------------------------------------------------------
        | CLIENT BINDING
        |--------------------------------------------------------------------------
        */
        Route::bind('client', function ($value) {
            return Client::where('id', $value)
                ->where('company_id', auth()->user()->company_id)
                ->firstOrFail();
        });

        /*
        |--------------------------------------------------------------------------
        | PAYMENT BINDING
        |--------------------------------------------------------------------------
        */
        Route::bind('payment', function ($value) {
            return Payment::where('id', $value)
                ->where('company_id', auth()->user()->company_id)
                ->firstOrFail();
        });

        /*
        |--------------------------------------------------------------------------
        | EXPENSE BINDING
        |--------------------------------------------------------------------------
        */
        Route::bind('expense', function ($value) {
            return Expense::where('id', $value)
                ->where('company_id', auth()->user()->company_id)
                ->firstOrFail();
        });
    }
}