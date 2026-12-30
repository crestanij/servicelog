<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_integrations', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 64)->unique();
            $table->string('auth_mode', 32)->default('none'); // none, oauth, api_key, bearer_token
            $table->string('mcp_url')->default('https://www.carjam.co.nz/mcp/');
            $table->string('client_id')->nullable();
            $table->text('client_secret')->nullable();
            $table->text('api_key')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('settings_json')->nullable();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_integrations');
    }
};
