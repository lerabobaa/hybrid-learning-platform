<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL may have created these tables before rejecting an index name.
        if (! Schema::hasTable('subject_topics')) {
            Schema::create('subject_topics', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->string('title', 120);
                $table->unsignedInteger('position');
                $table->index(['subject_id', 'position']);
            });
        }

        if (! Schema::hasTable('subject_plan_items')) {
            Schema::create('subject_plan_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_topic_id')->constrained()->cascadeOnDelete();
                $table->string('type', 20);
                $table->string('title', 120);
                $table->longText('content');
                $table->unsignedInteger('expected_minutes');
                $table->boolean('is_visible');
                $table->unsignedInteger('position');
                $table->timestamps();
                $table->index(['subject_topic_id', 'position']);
            });
        }

        if (! Schema::hasTable('enrollment_plan_topics')) {
            Schema::create('enrollment_plan_topics', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subject_enrollment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_topic_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('position');
            });
        }

        $this->ensureUniqueIndex(
            'enrollment_plan_topics',
            ['subject_enrollment_id', 'subject_topic_id'],
            'enrollment_plan_topics_enrollment_topic_unique',
        );

        if (! Schema::hasTable('enrollment_plan_items')) {
            Schema::create('enrollment_plan_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subject_enrollment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('enrollment_plan_topic_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_plan_item_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('position');
                $table->unsignedBigInteger('viewed_ms')->default(0);
                $table->uuid('tracking_token')->nullable();
                $table->unsignedBigInteger('tracking_started_ms')->nullable();
                $table->unsignedBigInteger('tracking_reported_ms')->default(0);
                $table->timestamp('completed_at')->nullable();
                $table->index(['enrollment_plan_topic_id', 'position']);
            });
        }

        $this->ensureUniqueIndex(
            'enrollment_plan_items',
            ['subject_enrollment_id', 'subject_plan_item_id'],
            'enrollment_plan_items_enrollment_item_unique',
        );
    }

    private function ensureUniqueIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasIndex($table, $columns, 'unique')) {
            Schema::table($table, function (Blueprint $table) use ($columns, $name) {
                $table->unique($columns, $name);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_plan_items');
        Schema::dropIfExists('enrollment_plan_topics');
        Schema::dropIfExists('subject_plan_items');
        Schema::dropIfExists('subject_topics');
    }
};
