<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('examination_number', 50)->unique();
            $table->string('reference_number', 50)->nullable()->unique();
            $table->string('surname');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('suffix', 20)->nullable();
            $table->date('date_of_birth');
            $table->string('email')->nullable();
            $table->string('shs_school')->nullable();
            $table->string('strand', 50)->nullable();
            $table->year('year_graduated')->nullable();
            $table->string('school_year', 20)->nullable();
            $table->string('batch_number', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Primary public verification lookup index
            $table->index(['examination_number', 'date_of_birth'], 'idx_applicants_exam_no_dob');
            $table->index(['school_year', 'batch_number'], 'idx_applicants_sy_batch');
            $table->index(['surname', 'first_name'], 'idx_applicants_full_name');
            $table->index('strand', 'idx_applicants_strand');
            $table->index('email', 'idx_applicants_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicants');
    }
};
