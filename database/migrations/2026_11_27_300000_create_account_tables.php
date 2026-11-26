<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a shop's money is: Cash in Hand (one per shop, created by the
 * provisioner, can't be deleted) and the bank accounts the shop adds.
 * account_transactions is the append-only ledger of every rupee in or out;
 * accounts.balance is a cache of its sum and can be rebuilt from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // cash | bank
            $table->string('name', 80);
            $table->string('bank_name', 80)->nullable();
            $table->string('account_title', 120)->nullable();
            $table->string('account_number', 40)->nullable();
            // Card payments taken on this machine are paid into this account.
            $table->string('card_machine', 60)->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'name']);
        });

        Schema::create('account_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->date('entry_date');
            $table->string('type', 30);
            $table->decimal('amount', 14, 2); // + in, − out
            $table->nullableMorphs('reference');
            $table->string('description', 160)->nullable();
            $table->boolean('is_reversal')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['account_id', 'entry_date', 'id']);
            $table->index(['shop_id', 'type', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_transactions');
        Schema::dropIfExists('accounts');
    }
};
