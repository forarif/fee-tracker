<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The search also looks inside names, so MySQL reads every student and never uses these two indexes.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropIndex(['phone']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index('email');
            $table->index('phone');
        });
    }
};
