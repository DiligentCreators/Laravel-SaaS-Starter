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
        Schema::create('product_settings', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->string('identification');
            $table->string('central_domain');
            $table->string('domain_verification_prefix');
            $table->json('modules');
            $table->string('support_address')->nullable();
            $table->string('sms_driver')->nullable();
            $table->string('sms_from')->nullable();
            $table->string('google_client_id')->nullable();
            $table->text('google_client_secret')->nullable();
            $table->string('google_redirect_uri')->nullable();
            $table->string('github_client_id')->nullable();
            $table->text('github_client_secret')->nullable();
            $table->string('github_redirect_uri')->nullable();
            $table->text('stripe_key')->nullable();
            $table->text('stripe_secret')->nullable();
            $table->text('stripe_webhook_secret')->nullable();
            $table->string('cashier_currency')->nullable();
            $table->string('reverb_app_id')->nullable();
            $table->string('reverb_app_key')->nullable();
            $table->text('reverb_app_secret')->nullable();
            $table->string('reverb_host')->nullable();
            $table->unsignedSmallInteger('reverb_port')->nullable();
            $table->string('reverb_scheme')->nullable();
            $table->boolean('demo_enabled')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_settings');
    }
};
