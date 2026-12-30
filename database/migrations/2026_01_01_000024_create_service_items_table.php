<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_event_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 24)->default('part'); // part, consumable, labour, fee
            $table->string('category', 48)->nullable();
            $table->string('name');
            $table->string('brand', 80)->nullable();
            $table->string('part_number', 80)->nullable();
            $table->string('specification', 120)->nullable();
            $table->decimal('quantity', 8, 2)->default(1);
            $table->string('unit', 24)->nullable();
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->decimal('total_cost', 10, 2)->nullable();
            $table->unsignedSmallInteger('warranty_months')->nullable();
            $table->unsignedInteger('warranty_km')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_items');
    }
};
