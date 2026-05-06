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
        Schema::create('audit_logs', function (Blueprint $table) {

            $table->id();

            // 🔐 SaaS scoping
            $table->foreignId('company_id')->nullable()->index();

            // 👤 Actor (who did the action)
            $table->foreignId('user_id')->nullable()->index();

            // 📌 Action details
            $table->string('action'); 
            // e.g. "invoice_created", "payment_added", "client_deleted"

            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();

            // 📊 Change tracking (before/after)
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // 🌐 Context
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();

            // 📌 Optional metadata
            $table->json('metadata')->nullable();

            $table->timestamps();

            // 🚀 Indexes for fast reporting
            $table->index(['company_id', 'action']);
            $table->index(['model_type', 'model_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};