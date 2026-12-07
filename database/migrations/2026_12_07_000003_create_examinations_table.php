<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('school_year', 20);
            $table->string('batch_number', 50)->nullable();
            $table->date('exam_date');
            $table->timestamp('results_release_at')->nullable()->comment('Scheduled date/time when results become publicly visible');
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_year', 'batch_number'], 'idx_examinations_sy_batch');
            $table->index(['status', 'results_release_at'], 'idx_examinations_status_release');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('examinations');
    }
};
