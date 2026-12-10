<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theory_steps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('subject_plan_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title', 160);
            $table->text('summary')->nullable();
            $table->string('button_label', 80)->nullable();
            $table->longText('html');
            $table->longText('css')->nullable();
            $table->longText('javascript')->nullable();
            $table->index(['subject_plan_item_id', 'position']);
        });

        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->json('theory_step_progress')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_plan_items', function (Blueprint $table) {
            $table->dropColumn('theory_step_progress');
        });
        Schema::dropIfExists('theory_steps');
    }
};
