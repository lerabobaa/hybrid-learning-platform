<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subject_plan_items', function (Blueprint $table) {
            $table->boolean('is_final_test')->default(false);
            $table->unsignedInteger('test_question_count')->nullable();
        });

        Schema::create('test_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_plan_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->json('questions');
            $table->json('answers');
            $table->json('flagged');
            $table->unsignedInteger('question_index')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('score')->nullable();
            $table->unsignedInteger('max_score');
            $table->boolean('passed')->default(false);
            $table->unique(['enrollment_plan_item_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_attempts');

        Schema::table('subject_plan_items', function (Blueprint $table) {
            $table->dropColumn(['is_final_test', 'test_question_count']);
        });
    }
};
