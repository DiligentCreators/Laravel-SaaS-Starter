<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workspace_webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('url');
            $table->string('description')->nullable();
            $table->json('events');
            $table->text('signing_secret');
            $table->string('secret_last_four', 4);
            $table->boolean('is_active')->default(true);
            $table->string('last_delivery_status')->nullable();
            $table->unsignedSmallInteger('last_delivery_code')->nullable();
            $table->timestamp('last_delivery_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'is_active'], 'workspace_webhooks_team_active_idx');
        });

        Schema::create('workspace_webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_webhook_id')->constrained()->cascadeOnDelete();
            $table->string('event');
            $table->string('status');
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['workspace_webhook_id', 'created_at'], 'webhook_deliveries_webhook_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_webhook_deliveries');
        Schema::dropIfExists('workspace_webhooks');
    }
};
