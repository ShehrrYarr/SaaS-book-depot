<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class sets: the booklist of a class at a school for one academic session
 * (e.g. Class 5, City Grammar School, 2026–27). Selling a set adds its items
 * to the cart. Each new session starts from a copy of the previous one's
 * sets; old sets stay as history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name', 20);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['shop_id', 'name']);
        });

        Schema::create('class_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_id')->nullable()->comment('Null = any school')->constrained('customers')->restrictOnDelete();
            $table->foreignId('grade_id')->constrained()->restrictOnDelete();
            $table->string('label', 60)->nullable()->comment('Tells apart two sets of one class, e.g. Science group');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('copied_from_id')->nullable()->constrained('class_sets')->nullOnDelete();
            $table->timestamps();

            $table->index(['shop_id', 'academic_session_id', 'school_id', 'grade_id']);
        });

        Schema::create('class_set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->decimal('quantity', 12, 3)->default(1)->comment('In base units');
            $table->boolean('is_optional')->default(false)->comment('Starts unticked at the till');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['class_set_id', 'variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_set_items');
        Schema::dropIfExists('class_sets');
        Schema::dropIfExists('academic_sessions');
    }
};
