<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MATH AI: topics, subtopics (cheat sheets), НМТ-format test tasks and student results.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mathai_topics', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('mathai_subtopics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('mathai_topics')->cascadeOnDelete();
            $table->string('slug', 120);
            $table->string('title', 200);
            $table->string('summary', 500)->nullable();
            $table->longText('cheat_sheet')->nullable();
            $table->string('lesson_url', 2048)->nullable();
            $table->string('interactive_type', 40)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['topic_id', 'slug']);
        });

        Schema::create('mathai_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained('mathai_topics')->cascadeOnDelete();
            $table->foreignId('subtopic_id')->nullable()->constrained('mathai_subtopics')->nullOnDelete();
            $table->string('key', 80)->nullable();
            $table->string('type', 20);
            $table->text('prompt');
            $table->json('options')->nullable();
            $table->json('answer');
            $table->text('hint')->nullable();
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['topic_id', 'key']);
        });

        Schema::create('mathai_test_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained('mathai_topics')->cascadeOnDelete();
            $table->json('task_ids');
            $table->unsignedSmallInteger('current_index')->default(0);
            $table->unsignedSmallInteger('score')->default(0);
            $table->unsignedSmallInteger('max_score');
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'topic_id']);
        });

        Schema::create('mathai_test_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('mathai_test_attempts')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('mathai_tasks')->cascadeOnDelete();
            $table->json('response');
            $table->unsignedTinyInteger('tries')->default(1);
            $table->boolean('is_correct')->default(false);
            $table->boolean('correct_first_try')->default(false);
            $table->unsignedTinyInteger('points')->default(0);
            $table->timestamps();

            $table->unique(['attempt_id', 'task_id']);
        });

        Schema::create('mathai_subtopic_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subtopic_id')->constrained('mathai_subtopics')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'subtopic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mathai_subtopic_views');
        Schema::dropIfExists('mathai_test_answers');
        Schema::dropIfExists('mathai_test_attempts');
        Schema::dropIfExists('mathai_tasks');
        Schema::dropIfExists('mathai_subtopics');
        Schema::dropIfExists('mathai_topics');
    }
};
