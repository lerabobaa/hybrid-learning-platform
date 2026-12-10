<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->json('practice_step_progress')->nullable();
        });

        Schema::table('practice_attempts', function (Blueprint $table) {
            $table->json('step_progress')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('practice_attempts', function (Blueprint $table) {
            $table->dropColumn('step_progress');
        });

        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->dropColumn('practice_step_progress');
        });
    }
};
