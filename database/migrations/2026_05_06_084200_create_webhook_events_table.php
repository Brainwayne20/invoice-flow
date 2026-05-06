<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | STRIPE IDENTIFIER (REPLAY PROTECTION)
            |--------------------------------------------------------------------------
            */
            $table->string('event_id')->unique();

            /*
            |--------------------------------------------------------------------------
            | EVENT DATA
            |--------------------------------------------------------------------------
            */
            $table->string('type');

            // Better than longText for Laravel casting + queries
            $table->json('payload');

            /*
            |--------------------------------------------------------------------------
            | PROCESSING STATE
            |--------------------------------------------------------------------------
            */
            $table->enum('status', ['received', 'processed', 'failed'])
                ->default('received');

            /*
            |--------------------------------------------------------------------------
            | SAAS RELATION CONTEXT
            |--------------------------------------------------------------------------
            */
            $table->foreignId('company_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('invoice_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | ERROR TRACKING
            |--------------------------------------------------------------------------
            */
            $table->text('error_message')->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | INDEXES (PERFORMANCE)
            |--------------------------------------------------------------------------
            */
            $table->index('type');
            $table->index('status');
            $table->index(['company_id', 'status']);
            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};