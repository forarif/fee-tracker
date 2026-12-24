<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_drafts', function (Blueprint $table) {
            $table->id();
            // A draft is not money history, so it goes away with the student.
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('language', 2);
            $table->string('status', 20);
            // The pending balance when the draft was asked for. The app puts it in the text, not the AI.
            $table->unsignedBigInteger('amount_paise');
            $table->text('body')->nullable();
            $table->string('error')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->string('model', 100)->nullable();
            // Added up over all tries, because a failed try costs money too.
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            // Millionths of a US dollar. Null when the price of the model is not known.
            $table->unsignedBigInteger('cost_micro_usd')->nullable()->default(0);
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            // For the daily limit of each user.
            $table->index(['requested_by', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_drafts');
    }
};
