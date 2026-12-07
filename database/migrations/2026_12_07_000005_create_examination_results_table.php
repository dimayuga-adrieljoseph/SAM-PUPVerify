<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('examination_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->enum('status', ['PASSED', 'FAILED', 'PENDING', 'ON_HOLD'])->default('PENDING');
            $table->decimal('pupcet_total_score', 6, 2)->nullable()->comment('PUPCET total score for ranking and qualification');
            $table->text('remarks')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['applicant_id', 'examination_id'], 'uq_exam_results_applicant_exam');
            $table->index(['examination_id', 'status'], 'idx_exam_results_exam_status');
            $table->index('pupcet_total_score', 'idx_exam_results_score');
            $table->index('status', 'idx_exam_results_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('examination_results');
    }
};
