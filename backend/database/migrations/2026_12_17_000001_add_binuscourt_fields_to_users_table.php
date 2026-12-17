<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sso_subject')->nullable()->unique()->after('id');
            $table->string('university_id', 50)->nullable()->unique()->after('sso_subject');
            $table->string('user_type', 32)->nullable()->after('email');
            $table->string('role', 32)->default(UserRole::USER->value)->index()->after('user_type');
            $table->boolean('is_active')->default(true)->index()->after('role');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'sso_subject',
                'university_id',
                'user_type',
                'role',
                'is_active',
                'last_login_at',
            ]);
        });
    }
};
