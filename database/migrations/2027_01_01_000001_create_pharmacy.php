<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->enum('role', ['manager', 'cashier']);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('city');
            $t->string('phone')->nullable();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('sku')->unique();
            $t->string('name')->index();
            $t->string('unit');
            $t->unsignedInteger('price');
            $t->unsignedInteger('minimum');
            $t->boolean('restricted')->default(true);
        });
        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('lot');
            $t->string('invoice');
            $t->date('expiry')->index();
            $t->unsignedInteger('cost');
            $t->unsignedInteger('received');
            $t->unsignedInteger('stock');
            $t->dateTime('arrived');
            $t->unique(['supplier_id', 'invoice', 'product_id', 'lot']);
        });
        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();
            $t->foreignId('user_id')->constrained();
            $t->dateTime('sold')->index();
            $t->unsignedBigInteger('total');
            $t->unsignedBigInteger('paid');
            $t->string('rx')->nullable();
        });
        Schema::create('lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained();
            $t->foreignId('batch_id')->constrained();
            $t->unsignedInteger('qty');
            $t->unsignedInteger('price');
        });
        Schema::create('withdrawals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->unsignedInteger('qty');
            $t->string('reason');
            $t->dateTime('removed');
        });
    }

    public function down(): void
    {
        foreach (['withdrawals', 'lines', 'sales', 'batches', 'products', 'suppliers', 'users'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
