<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Multi-tenant safety
            $table->foreignId('company_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('invoice_id')
                ->constrained()
                ->cascadeOnDelete();

            // Financial
            $table->decimal('amount', 12, 2);

            // Payment details
            $table->string('payment_method')->nullable(); // stripe, bank, cash
            $table->string('provider')->nullable(); // stripe, flutterwave, manual
            $table->string('provider_reference')->nullable(); // stripe payment intent ID
            $table->string('reference')->nullable(); // internal ref

            // Status lifecycle
            $table->string('status')->default('completed');
            // pending, completed, failed, refunded

            $table->timestamp('paid_at')->nullable();

            $table->date('payment_date')->nullable(); // manual entry support
            $table->text('notes')->nullable();

            $table->timestamps();

            // Performance indexes
            $table->index(['company_id', 'invoice_id']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};