<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            // Not unique: brothers and sisters may share a parent's email.
            $table->string('email')->index();
            $table->string('phone', 20)->index();
            // Money is stored as whole paise, so there are no rounding errors.
            $table->unsignedBigInteger('total_fee_paise');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
