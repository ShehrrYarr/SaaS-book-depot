<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shop staff accounts. Every user belongs to exactly one shop, and an email
 * address only has to be unique within its shop (the same person can work
 * at two shops with two separate logins).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('shop_id')->after('id')->constrained()->cascadeOnDelete();
            $table->string('phone', 30)->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('password');
            // Hashed PIN an admin types at the till to approve one restricted action (Phase 4).
            $table->string('pin')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');

            $table->dropUnique('users_email_unique');
            $table->unique(['shop_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['shop_id', 'email']);
            $table->unique('email');
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn(['phone', 'is_active', 'pin', 'last_login_at']);
        });
    }
};
