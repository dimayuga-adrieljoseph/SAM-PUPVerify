<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'admin', 'staff'])
                ->default('admin')
                ->after('password');
            $table->boolean('is_active')
                ->default(true)
                ->after('role');
            $table->timestamp('last_login_at')
                ->nullable()
                ->after('is_active');
            $table->softDeletes();

            $table->index(['role', 'is_active'], 'idx_users_role_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_role_active');
            $table->dropSoftDeletes();
            $table->dropColumn(['role', 'is_active', 'last_login_at']);
        });
    }
};
