<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('college')->nullable();
            $table->string('campus')->default('Sta. Mesa');
            $table->decimal('pupcet_cutoff', 6, 2)->nullable()->comment('Minimum PUPCET score required for qualification');
            $table->unsignedInteger('slots')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campus', 'is_active'], 'idx_programs_campus_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
