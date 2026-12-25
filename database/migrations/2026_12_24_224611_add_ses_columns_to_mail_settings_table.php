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
        Schema::table('mail_settings', function (Blueprint $table) {
            $table->text('ses_key')->nullable()->after('mailgun_secret');
            $table->text('ses_secret')->nullable()->after('ses_key');
            $table->string('ses_region')->nullable()->after('ses_secret');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mail_settings', function (Blueprint $table) {
            $table->dropColumn(['ses_key', 'ses_secret', 'ses_region']);
        });
    }
};
