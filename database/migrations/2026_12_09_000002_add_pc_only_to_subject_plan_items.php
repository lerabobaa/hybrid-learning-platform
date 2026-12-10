<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subject_plan_items', function (Blueprint $table) {
            $table->boolean('is_pc_only')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('subject_plan_items', function (Blueprint $table) {
            $table->dropColumn('is_pc_only');
        });
    }
};
