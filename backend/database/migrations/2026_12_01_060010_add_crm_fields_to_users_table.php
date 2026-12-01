<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_id')->nullable()->unique()->after('id');
            $table->string('role')->default('telecaller')->after('password');
            $table->string('phone')->nullable()->after('role');
            $table->string('profile_picture')->nullable()->after('phone');
            $table->string('google_id')->nullable()->unique()->after('profile_picture');
            $table->string('github_id')->nullable()->unique()->after('google_id');
            $table->string('linkedin_id')->nullable()->unique()->after('github_id');
            $table->string('auth_provider')->default('local')->after('linkedin_id');
            $table->string('department')->nullable()->after('auth_provider');
            $table->boolean('is_active')->default(true)->after('department');
            $table->string('status')->default('active')->after('is_active');
            $table->boolean('email_verified')->default(false)->after('status');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->after('email_verified');
            $table->timestamp('last_login')->nullable()->after('created_by');
            $table->boolean('is_deleted')->default(false)->after('last_login');
            $table->timestamp('deleted_at')->nullable()->after('is_deleted');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn([
                'user_id', 'role', 'phone', 'profile_picture',
                'google_id', 'github_id', 'linkedin_id', 'auth_provider',
                'department', 'is_active', 'status', 'email_verified',
                'last_login', 'is_deleted', 'deleted_at',
            ]);
        });
    }
};
