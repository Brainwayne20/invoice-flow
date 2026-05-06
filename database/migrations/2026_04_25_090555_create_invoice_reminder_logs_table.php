<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_reminder_logs', function (Blueprint $table) {
            $table->id();

            // 🔗 Core relationships
            $table->foreignId('invoice_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('company_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('client_id')
                ->constrained()
                ->cascadeOnDelete();

            // 📊 Reminder metadata
            $table->string('type')->default('email');
            $table->string('channel')->default('email'); // email, sms, etc.

            // 🔁 Escalation tracking
            $table->unsignedTinyInteger('level')->default(1);
            // 1 = polite, 2 = warning, 3 = final notice

            // 🧠 Status tracking
            $table->string('status')->default('sent'); 
            // sent, failed, bounced

            // 📅 Timing
            $table->timestamp('sent_at')->nullable();

            // 🧾 Optional metadata (future-proofing)
            $table->json('meta')->nullable();

            $table->timestamps();

            // ⚡ Performance indexes (VERY important at scale)
            $table->index(['invoice_id', 'sent_at']);
            $table->index(['client_id', 'sent_at']);
            $table->index(['company_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_reminder_logs');
    }
};