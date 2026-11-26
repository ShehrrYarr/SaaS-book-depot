<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 60)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('ntn', 30)->nullable();
            $table->string('strn', 30)->nullable();

            // Subscription, managed by the Super Admin (see App\Enums\ShopStatus).
            $table->string('status', 20)->default('trial')->index();
            $table->string('plan_name', 60)->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->string('suspension_reason')->nullable();
            $table->timestamp('suspended_at')->nullable();

            // Per-shop preferences that later phases add (tax, stock rules, …).
            $table->json('settings')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shops');
    }
};
