<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->json('practice_progress')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->dropColumn('practice_progress');
        });
    }
};
