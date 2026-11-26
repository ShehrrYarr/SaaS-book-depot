<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers (and schools) get a price level, a credit limit and a balance;
 * suppliers arrive. Both keep their running account in party_ledger_entries
 * (append-only); the balance columns cache its sum.
 *
 * Balances are what the party owes the shop (customers) or what the shop
 * owes the party (suppliers). A negative balance is an advance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('price_level', 20)->default('retail')->after('type');
            $table->decimal('credit_limit', 14, 2)->nullable()->after('price_level');
            $table->decimal('opening_balance', 14, 2)->default(0)->after('credit_limit');
            $table->decimal('balance', 14, 2)->default(0)->after('opening_balance');
            // The shop's default "Walk-in Customer" for cash sales (one per shop).
            $table->boolean('is_walk_in')->default(false)->after('is_active');
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('address')->nullable();
            $table->string('ntn', 30)->nullable();
            $table->text('notes')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['shop_id', 'name']);
        });

        Schema::create('party_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->morphs('party'); // customer | supplier
            $table->date('entry_date');
            $table->string('type', 30);
            $table->decimal('amount', 14, 2); // + raises the balance, − lowers it
            $table->nullableMorphs('reference');
            $table->string('description', 160)->nullable();
            $table->boolean('is_reversal')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['party_type', 'party_id', 'entry_date', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_ledger_entries');
        Schema::dropIfExists('suppliers');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['price_level', 'credit_limit', 'opening_balance', 'balance', 'is_walk_in']);
        });
    }
};
