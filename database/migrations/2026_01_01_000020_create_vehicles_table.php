<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('plate', 16)->unique();
            $table->string('nickname')->nullable();
            $table->string('make', 80);
            $table->string('model', 100);
            $table->string('submodel', 120)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('colour', 64)->nullable();
            $table->string('vin', 32)->nullable()->index();
            $table->string('chassis', 32)->nullable();
            $table->string('fuel_type', 32)->default('petrol'); // petrol, diesel, hybrid, phev, ev, lpg, other
            $table->unsignedInteger('engine_cc')->nullable();
            $table->string('transmission', 48)->nullable();
            $table->string('body_style', 64)->nullable();
            $table->date('first_registered_nz_at')->nullable();
            $table->date('purchased_at')->nullable();
            $table->date('sold_at')->nullable();
            $table->boolean('is_active')->default(true)->index();

            // NZ Compliance fields
            $table->date('wof_expires_at')->nullable()->index();
            $table->date('rego_expires_at')->nullable()->index();
            $table->boolean('ruc_enabled')->default(false);
            $table->unsignedInteger('ruc_paid_to_km')->nullable();
            $table->string('ruc_licence_number', 64)->nullable();

            // Glovebox quick-specs & extra metadata
            $table->json('specs_json')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('external_source', 48)->nullable();
            $table->timestamp('external_synced_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
