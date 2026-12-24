<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Historical rows cannot be distinguished as tenant or central mail, so they
     * are backfilled as central with a null team_id rather than guessing a tenant.
     */
    public function up(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('origin')->default('central')->after('team_id');
        });

        DB::table('email_logs')->update([
            'origin' => 'central',
            'team_id' => null,
        ]);

        Schema::table('email_logs', function (Blueprint $table) {
            $table->index(['origin', 'team_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropIndex(['origin', 'team_id', 'created_at']);
            $table->dropConstrainedForeignId('team_id');
            $table->dropColumn('origin');
        });
    }
};
