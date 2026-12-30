<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workshop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('serviced_at')->index();
            $table->unsignedInteger('odometer_km')->nullable()->index();
            $table->string('title');
            $table->string('category', 32)->default('routine_service')->index();
            // routine_service, repair, wof_cof, tyres, brakes, battery, diagnostics, body_glass, compliance, other
            $table->string('performed_by')->nullable();
            $table->string('invoice_number', 80)->nullable();
            $table->decimal('labour_cost', 10, 2)->nullable();
            $table->decimal('parts_cost', 10, 2)->nullable();
            $table->decimal('total_cost', 10, 2)->nullable();
            $table->boolean('gst_included')->default(true);
            $table->text('summary')->nullable();
            $table->text('recommendations')->nullable();
            $table->boolean('recommendations_resolved')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_events');
    }
};
