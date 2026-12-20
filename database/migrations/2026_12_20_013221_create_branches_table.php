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
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['team_id', 'slug']);
        });

        Schema::create('branch_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['branch_id', 'user_id']);
        });

        $now = now();

        DB::table('teams')
            ->orderBy('id')
            ->each(function (object $team) use ($now): void {
                $branchId = DB::table('branches')->insertGetId([
                    'team_id' => $team->id,
                    'name' => 'Main',
                    'slug' => 'main',
                    'is_default' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $memberIds = DB::table('team_members')
                    ->where('team_id', $team->id)
                    ->pluck('user_id');

                foreach ($memberIds as $userId) {
                    DB::table('branch_members')->insert([
                        'team_id' => $team->id,
                        'branch_id' => $branchId,
                        'user_id' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_members');
        Schema::dropIfExists('branches');
    }
};
