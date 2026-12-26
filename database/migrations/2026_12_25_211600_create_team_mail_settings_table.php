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
        Schema::create('team_mail_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('use_platform_default')->default(true);
            $table->string('mailer')->nullable();
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();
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
            $table->text('ses_key')->nullable();
            $table->text('ses_secret')->nullable();
            $table->string('ses_region')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_mail_settings');
    }
};
