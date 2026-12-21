<?php

namespace App\Console\Commands;

use App\Demo\SyncDemoData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

#[Signature('demo:sync')]
#[Description('Seed demo data when DEMO_ENABLED is true, or remove it when the flag is false')]
class SyncDemoDataCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SyncDemoData $syncDemoData): int
    {
        try {
            $syncDemoData->sync();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Demo data could not be synchronized.');

            return self::FAILURE;
        }

        if (config('demo.enabled')) {
            $this->info('Demo data is enabled and has been seeded.');

            return self::SUCCESS;
        }

        $this->info('Demo data is disabled and demo records have been removed.');

        return self::SUCCESS;
    }
}
