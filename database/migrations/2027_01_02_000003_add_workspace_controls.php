<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // Preserve the original manager/cashier role for backwards compatibility.
            // A nullable profile adds pharmacist/accountant without rewriting old roles.
            $t->string('access_profile', 30)->nullable();
            $t->json('denied_permissions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('access_version')->default(1);
            $t->unsignedBigInteger('notification_cursor')->nullable();
            $t->dateTime('notifications_checked_at')->nullable();
        });
        Schema::create('workspace_notices', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->constrained();
            $t->string('event_key', 150);
            $t->string('permission', 50);
            $t->string('category', 30);
            $t->string('title', 150);
            $t->string('body', 500);
            $t->string('url', 200);
            $t->dateTime('read_at')->nullable();
            $t->dateTime('resolved_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'event_key']);
            $t->index(['user_id', 'read_at', 'created_at']);
        });
        Schema::create('access_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->foreignId('subject_id')->nullable()->constrained('users');
            $t->string('action', 80);
            $t->json('details');
            $t->dateTime('created_at')->index();
        });
        Schema::create('document_settings', function (Blueprint $t) {
            $t->unsignedTinyInteger('id')->primary();
            $t->json('profile');
            $t->foreignId('updated_by')->nullable()->constrained('users');
            $t->dateTime('updated_at')->nullable();
        });
        DB::table('document_settings')->insert(['id'=>1, 'profile'=>'{}']);
        Schema::table('sales', fn (Blueprint $t) => $t->json('print_profile')->nullable());
        Schema::table('purchases', fn (Blueprint $t) => $t->json('print_profile')->nullable());
    }

    public function down(): void
    {
        throw new RuntimeException('Access controls and audit history must not be removed by rollback. Restore a verified backup on an isolated instance instead.');
    }
};
