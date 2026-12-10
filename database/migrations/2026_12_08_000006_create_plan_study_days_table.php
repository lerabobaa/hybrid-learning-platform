<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_study_days', function (Blueprint $table) {
            $table->foreignId('enrollment_plan_item_id')->constrained()->cascadeOnDelete();
            $table->date('study_date');
            $table->unsignedBigInteger('viewed_ms');
            $table->primary(['enrollment_plan_item_id', 'study_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_study_days');
    }
};
