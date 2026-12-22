<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Exact amounts instead of floating point, and stock as a whole number.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('smartphones', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->change();
            $table->decimal('sale_price', 10, 2)->nullable()->change();
            $table->integer('quantity')->change();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('total_price', 12, 2)->change();
            $table->decimal('subtotal', 12, 2)->nullable()->change();
            $table->decimal('discount', 12, 2)->default(0)->change();
        });
        Schema::table('order_smartphone', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->change();
        });
        Schema::table('discount_codes', function (Blueprint $table) {
            $table->decimal('value', 10, 2)->change();
            $table->decimal('min_order', 10, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('smartphones', function (Blueprint $table) {
            $table->float('price')->change();
            $table->float('sale_price')->nullable()->change();
            $table->float('quantity')->change();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->float('total_price')->change();
            $table->float('subtotal')->nullable()->change();
            $table->float('discount')->default(0)->change();
        });
        Schema::table('order_smartphone', function (Blueprint $table) {
            $table->float('price')->nullable()->change();
        });
        Schema::table('discount_codes', function (Blueprint $table) {
            $table->float('value')->change();
            $table->float('min_order')->default(0)->change();
        });
    }
};
