<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $t) {
            $t->id();
            $t->string('label')->unique();
        });
        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('unit_id')->nullable()->constrained();
        });
        DB::table('units')->insertUsing(['label'], DB::table('products')->select('unit')->distinct());
        DB::statement('UPDATE products SET unit_id = (SELECT id FROM units WHERE label = products.unit)');
        if (DB::table('products')->whereNull('unit_id')->exists()) {
            throw new RuntimeException('Unit mapping incomplete.');
        }
        Schema::table('products', function (Blueprint $t) {
            $t->unsignedBigInteger('unit_id')->nullable(false)->change();
        });
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('unit'));

        Schema::create('prescriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->unique()->constrained();
            $t->string('reference');
            $t->text('patient_code')->nullable();
            $t->text('prescriber')->nullable();
            $t->date('issued')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users');
            $t->dateTime('verified_at')->nullable();
        });
        Schema::create('prescription_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prescription_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->text('directions');
            $t->unique(['prescription_id', 'product_id']);
        });
        DB::table('prescriptions')->insertUsing(['sale_id', 'reference'], DB::table('sales')->select('id', 'rx')->whereNotNull('rx'));
        Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('rx'));
    }

    public function down(): void
    {
        if (DB::table('prescriptions')->whereNotNull('verified_at')->exists()) {
            throw new RuntimeException('Rollback would discard verified prescription copies. Restore a matching backup.');
        }
        Schema::table('sales', fn (Blueprint $t) => $t->string('rx')->nullable());
        DB::statement('UPDATE sales SET rx = (SELECT reference FROM prescriptions WHERE sale_id = sales.id)');
        Schema::drop('prescription_items');
        Schema::drop('prescriptions');
        Schema::table('products', fn (Blueprint $t) => $t->string('unit')->nullable());
        DB::statement('UPDATE products SET unit = (SELECT label FROM units WHERE id = products.unit_id)');
        Schema::table('products', fn (Blueprint $t) => $t->string('unit')->nullable(false)->change());
        Schema::table('products', fn (Blueprint $t) => $t->dropConstrainedForeignId('unit_id'));
        Schema::drop('units');
    }
};
