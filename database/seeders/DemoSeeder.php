<?php

namespace Database\Seeders;

use App\Demo\SyncDemoData;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Seed or remove demo data from the DEMO_ENABLED flag.
     */
    public function run(SyncDemoData $syncDemoData): void
    {
        $syncDemoData->sync();
    }
}
