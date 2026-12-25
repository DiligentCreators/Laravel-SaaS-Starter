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
            $table->string('central_prefix')->default('platform')->after('product_name');
            $table->json('previous_central_prefixes')->nullable()->after('central_prefix');
            $table->string('billing_mode')->default('per_workspace')->after('cashier_currency');
            $table->unsignedInteger('workspace_price_minor')->default(0)->after('billing_mode');
            $table->json('module_prices')->nullable()->after('workspace_price_minor');
            $table->string('billing_currency', 3)->default('usd')->after('module_prices');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_settings', function (Blueprint $table) {
            $table->dropColumn([
                'central_prefix',
                'previous_central_prefixes',
                'billing_mode',
                'workspace_price_minor',
                'module_prices',
                'billing_currency',
            ]);
        });
    }
};
