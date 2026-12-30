<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_ingestions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('committed_service_event_id')->nullable()->constrained('service_events')->nullOnDelete();
            $table->string('source_type', 32)->default('invoice'); // invoice, handwritten_logbook, windscreen_label
            $table->string('status', 32)->default('pending')->index(); // pending, processing, ready_for_review, committed, failed, discarded
            $table->string('ai_driver', 32)->nullable();
            $table->json('source_files_json');
            $table->json('extracted_payload_json')->nullable();
            $table->string('confidence_level', 16)->nullable(); // high, medium, low
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_ingestions');
    }
};
