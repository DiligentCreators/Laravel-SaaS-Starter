<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('stripe_price_id')->nullable();
            $table->boolean('is_free')->default(false);
            $table->timestamps();
        });

        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature');
            $table->string('value');
            $table->timestamps();

            $table->unique(['plan_id', 'feature']);
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('status')->constrained()->nullOnDelete();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('event_id');
            $table->string('type');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });

        $now = now();

        $freePlanId = DB::table('plans')->insertGetId([
            'name' => 'Free',
            'slug' => 'free',
            'stripe_price_id' => null,
            'is_free' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $proPlanId = DB::table('plans')->insertGetId([
            'name' => 'Pro',
            'slug' => 'pro',
            'stripe_price_id' => null,
            'is_free' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('plan_features')->insert([
            ['plan_id' => $freePlanId, 'feature' => 'seats', 'value' => '3', 'created_at' => $now, 'updated_at' => $now],
            ['plan_id' => $freePlanId, 'feature' => 'branches', 'value' => '2', 'created_at' => $now, 'updated_at' => $now],
            ['plan_id' => $proPlanId, 'feature' => 'seats', 'value' => '25', 'created_at' => $now, 'updated_at' => $now],
            ['plan_id' => $proPlanId, 'feature' => 'branches', 'value' => '20', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('teams')->whereNull('plan_id')->update(['plan_id' => $freePlanId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
        });

        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plans');
    }
};
