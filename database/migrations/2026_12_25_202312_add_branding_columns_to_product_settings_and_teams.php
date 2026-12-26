<?php

use App\Settings\RuntimeSettingsCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_settings', function (Blueprint $table) {
            $table->string('logo_light_path')->nullable()->after('allow_workspace_theme_override');
            $table->string('logo_dark_path')->nullable()->after('logo_light_path');
            $table->string('favicon_path')->nullable()->after('logo_dark_path');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('theme');
        });

        $this->replaceLegacyIndigoDefault();

        try {
            Cache::forget(RuntimeSettingsCache::PRODUCT);
        } catch (Throwable) {
            // Cache may be unavailable during first install.
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_settings', function (Blueprint $table) {
            $table->dropColumn(['logo_light_path', 'logo_dark_path', 'favicon_path']);
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('logo_path');
        });
    }

    /**
     * Replace the previous built-in indigo default with Diligent Red.
     *
     * Custom themes and deliberately saved Indigo values that differ from the
     * old factory default are left unchanged.
     */
    private function replaceLegacyIndigoDefault(): void
    {
        if (! Schema::hasTable('product_settings')) {
            return;
        }

        $legacy = [
            'preset' => 'indigo',
            'light' => [
                'primary' => '#4f46e5',
                'accent' => '#0ea5e9',
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
            'dark' => [
                'primary' => '#6366f1',
                'accent' => '#38bdf8',
                'canvas' => '#09090b',
                'sidebar' => '#18181b',
            ],
        ];

        $replacement = [
            'preset' => 'diligent-red',
            'light' => [
                'primary' => '#df163e',
                'accent' => '#0ea5e9',
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
            'dark' => [
                'primary' => '#df163e',
                'accent' => '#38bdf8',
                'canvas' => '#09090b',
                'sidebar' => '#18181b',
            ],
        ];

        foreach (DB::table('product_settings')->select(['id', 'theme'])->cursor() as $row) {
            $theme = is_string($row->theme) ? json_decode($row->theme, true) : $row->theme;

            if (! is_array($theme) || ! $this->themesMatch($theme, $legacy)) {
                continue;
            }

            DB::table('product_settings')->where('id', $row->id)->update([
                'theme' => json_encode($replacement),
            ]);
        }
    }

    /**
     * Compare stored theme JSON with a known default payload.
     *
     * @param  array<string, mixed>  $theme
     * @param  array<string, mixed>  $expected
     */
    private function themesMatch(array $theme, array $expected): bool
    {
        if (($theme['preset'] ?? null) !== $expected['preset']) {
            return false;
        }

        foreach (['light', 'dark'] as $mode) {
            $actual = is_array($theme[$mode] ?? null) ? $theme[$mode] : [];
            $wanted = $expected[$mode];

            foreach ($wanted as $key => $value) {
                $stored = is_string($actual[$key] ?? null) ? strtolower($actual[$key]) : null;

                if ($stored !== $value) {
                    return false;
                }
            }
        }

        return true;
    }
};
