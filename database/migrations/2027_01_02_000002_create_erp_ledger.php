<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_settings', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->dateTime('started_at')->nullable();
            $t->date('closed_through')->nullable();
        });
        DB::table('erp_settings')->insert(['id' => 1]);
        Schema::create('accounts', function (Blueprint $t) {
            $t->unsignedInteger('code')->primary();
            $t->string('name', 100);
            $t->string('type', 20);
        });
        foreach ([
            [1000, 'Cash on hand', 'asset'], [1200, 'Inventory', 'asset'],
            [2000, 'Trade payables', 'liability'], [3000, 'Owner capital', 'equity'],
            [3100, 'Owner drawings', 'equity'], [3900, 'Opening balance clearing - review required', 'equity'],
            [4000, 'Sales revenue', 'revenue'], [5000, 'Cost of sales', 'expense'],
            [5100, 'Stock losses', 'expense'], [5200, 'Inventory write-downs', 'expense'],
            [6000, 'Operating expenses', 'expense'],
        ] as [$code, $name, $type]) {
            DB::table('accounts')->insert(compact('code', 'name', 'type'));
        }
        Schema::create('journals', function (Blueprint $t) {
            $t->id();
            $t->string('source', 30);
            $t->string('reference', 80);
            $t->string('memo', 255);
            $t->foreignId('user_id')->constrained();
            $t->dateTime('posted_at')->index();
            $t->unique(['source', 'reference']);
        });
        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_id')->constrained();
            $t->unsignedInteger('account_code');
            $t->foreign('account_code')->references('code')->on('accounts');
            $t->bigInteger('debit')->default(0);
            $t->bigInteger('credit')->default(0);
        });
        Schema::create('stock_balances', function (Blueprint $t) {
            $t->foreignId('product_id')->primary()->constrained();
            $t->unsignedBigInteger('qty')->default(0);
            $t->unsignedBigInteger('value')->default(0);
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('batch_id')->nullable()->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('reference', 100)->unique();
            $t->string('description', 255);
            $t->bigInteger('qty');
            $t->bigInteger('value');
            $t->dateTime('posted_at')->index();
        });
        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('invoice', 60);
            $t->unsignedBigInteger('total');
            $t->unsignedBigInteger('paid')->default(0);
            $t->unsignedBigInteger('freight')->default(0);
            $t->date('due_date');
            $t->dateTime('posted_at')->index();
            $t->unique(['supplier_id', 'invoice']);
        });
        Schema::create('supplier_payments', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();
            $t->foreignId('purchase_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->unsignedBigInteger('amount');
            $t->dateTime('posted_at');
        });
        Schema::create('period_closures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->date('closed_through')->unique();
            $t->dateTime('posted_at');
        });
        Schema::table('batches', function (Blueprint $t) {
            $t->foreignId('purchase_id')->nullable()->constrained();
            $t->unsignedBigInteger('receipt_value')->nullable();
        });
        Schema::table('lines', fn (Blueprint $t) => $t->unsignedBigInteger('cogs')->nullable());
    }

    public function down(): void
    {
        // Posted accounting history must not be silently erased by a rollback.
        if (DB::table('journals')->exists() || DB::table('stock_movements')->exists() || DB::table('purchases')->exists()) {
            throw new RuntimeException('ERP contains posted records. Restore a verified backup instead of rolling back this migration.');
        }
        Schema::table('lines', fn (Blueprint $t) => $t->dropColumn('cogs'));
        Schema::table('batches', function (Blueprint $t) {
            $t->dropConstrainedForeignId('purchase_id');
            $t->dropColumn('receipt_value');
        });
        foreach (['period_closures', 'supplier_payments', 'purchases', 'stock_movements', 'stock_balances', 'journal_lines', 'journals', 'accounts', 'erp_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
