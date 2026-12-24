<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // A cancelled payment stays in the table, but no total counts it.
            $table->timestamp('cancelled_at')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('action', 50);
            $table->string('reason');
            // No updated_at, because a log entry never changes.
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('cancelled_at');
        });
    }
};
