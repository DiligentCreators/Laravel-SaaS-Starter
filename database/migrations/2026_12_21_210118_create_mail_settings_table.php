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
        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mailer');
            $table->string('delivery');
            $table->string('from_address');
            $table->string('from_name');
            $table->string('smtp_host')->nullable();
            $table->unsignedSmallInteger('smtp_port')->nullable();
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password')->nullable();
            $table->string('smtp_scheme')->nullable();
            $table->text('postmark_token')->nullable();
            $table->string('postmark_message_stream')->nullable();
            $table->string('mailgun_domain')->nullable();
            $table->string('mailgun_region')->nullable();
            $table->string('mailgun_username')->nullable();
            $table->text('mailgun_secret')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
