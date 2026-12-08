<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->nullable()->constrained('examinations')->nullOnDelete();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_filename');
            $table->string('stored_disk', 50);
            $table->string('stored_path', 512);
            $table->enum('status', ['completed', 'completed_with_errors', 'failed'])->default('completed');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->json('errors')->nullable();
            $table->timestamps();

            $table->index(['examination_id', 'created_at'], 'idx_result_imports_exam_created');
            $table->index('imported_by', 'idx_result_imports_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_imports');
    }
};
