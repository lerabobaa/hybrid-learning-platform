<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->unsignedInteger('practice_attempt')->default(1);
            $table->decimal('practice_score', 11, 4)->nullable();
            $table->decimal('practice_max_score', 11, 4)->nullable();
        });

        Schema::create('practice_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_plan_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->json('progress')->nullable();
            $table->decimal('score', 11, 4)->nullable();
            $table->decimal('max_score', 11, 4)->nullable();
            $table->unsignedBigInteger('total_viewed_ms');
            $table->timestamp('completed_at');
            $table->unique(['enrollment_plan_item_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_attempts');

        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->dropColumn(['practice_attempt', 'practice_score', 'practice_max_score']);
        });
    }
};
