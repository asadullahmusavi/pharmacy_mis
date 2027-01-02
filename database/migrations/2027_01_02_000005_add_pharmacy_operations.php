<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelves', function (Blueprint $t) {
            $t->id(); $t->string('code', 30)->unique(); $t->string('name', 100);
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::table('products', function (Blueprint $t) {
            $t->string('generic_name', 150)->nullable()->index();
            $t->foreignId('shelf_id')->nullable()->constrained();
            $t->dateTime('archived_at')->nullable()->index();
            $t->string('archive_reason', 150)->nullable();
        });
        Schema::create('product_barcodes', function (Blueprint $t) {
            $t->id(); $t->foreignId('product_id')->constrained();
            $t->string('kind', 15); $t->string('code', 60);
            // Canonical keys include their identifier namespace and preserve leading zeroes.
            $t->string('lookup_key', 80)->unique(); $t->timestamps();
        });
        Schema::table('batches', fn (Blueprint $t) => $t->foreignId('shelf_id')->nullable()->constrained());
        Schema::table('withdrawals', function (Blueprint $t) {
            $t->string('kind', 20)->default('other');
            $t->string('disposal_reference', 80)->nullable();
        });
        Schema::table('lines', fn (Blueprint $t) => $t->string('scan_code', 255)->nullable());
        Schema::create('permission_roles', function (Blueprint $t) {
            $t->id(); $t->string('name', 80)->unique(); $t->string('base_profile', 30);
            $t->json('permissions'); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('permission_role_id')->nullable()->constrained('permission_roles');
            $t->string('employee_code', 30)->nullable()->unique();
            $t->string('department', 80)->nullable(); $t->string('job_title', 80)->nullable();
            $t->date('employment_started')->nullable();
            $t->string('employment_status', 20)->default('active');
        });
        Schema::create('employee_attendance', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->date('work_date');
            $t->dateTime('clocked_in_at'); $t->dateTime('clocked_out_at')->nullable();
            $t->unique(['user_id', 'work_date']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Operational records, barcode history and attendance must not be dropped. Restore a verified backup on an isolated instance.');
    }
};
