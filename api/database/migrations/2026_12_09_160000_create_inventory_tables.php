<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64)->unique();
            $table->string('name', 150);
            $table->foreignId('category_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->unsignedBigInteger('cost_price_cents')->default(0);
            $table->unsignedBigInteger('sale_price_cents')->default(0);
            $table->unsignedInteger('min_stock')->default(0);
            $table->integer('stock_balance')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('below_cost_confirmed_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->timestamp('below_cost_confirmed_at')->nullable();
            $table->timestamps();
            $table->index(['is_active', 'name']);
            $table->index(['stock_balance', 'min_stock']);
        });
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_stock_balance_check CHECK (stock_balance >= 0)');

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->enum('type', ['entrada', 'saida']);
            $table->unsignedInteger('quantity');
            $table->string('reason', 500)->nullable();
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('stock_movements')->restrictOnDelete()->restrictOnUpdate();
            $table->integer('balance_after');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['product_id', 'created_at']);
            $table->index('created_at');
        });
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_quantity_check CHECK (quantity > 0)');
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_balance_after_check CHECK (balance_after >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('categories');
    }
};
