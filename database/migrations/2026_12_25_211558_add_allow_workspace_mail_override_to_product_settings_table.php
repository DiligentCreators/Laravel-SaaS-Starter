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
        Schema::table('product_settings', function (Blueprint $table) {
            $table->boolean('allow_workspace_mail_override')->default(false)->after('allow_workspace_theme_override');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_settings', function (Blueprint $table) {
            $table->dropColumn('allow_workspace_mail_override');
        });
    }
};
