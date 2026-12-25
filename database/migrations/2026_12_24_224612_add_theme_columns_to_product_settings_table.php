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
            $table->json('theme')->nullable()->after('demo_enabled');
            $table->boolean('allow_workspace_theme_override')->default(true)->after('theme');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_settings', function (Blueprint $table) {
            $table->dropColumn(['theme', 'allow_workspace_theme_override']);
        });
    }
};
