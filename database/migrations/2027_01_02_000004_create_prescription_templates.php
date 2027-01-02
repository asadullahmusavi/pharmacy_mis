<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->longText('design'); // Versioned settings, including validated raster logo data.
            $t->unsignedInteger('version')->default(1);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_default')->default(false);
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('updated_by')->constrained('users');
            $t->timestamps();
        });
        Schema::table('prescriptions', function (Blueprint $t) {
            $t->longText('template_snapshot')->nullable();
            $t->text('clinical_record')->nullable(); // Encrypted JSON; never placed in audit/notification text.
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Prescription snapshots and clinical history must be retained. Restore a verified backup on an isolated installation instead.');
    }
};
