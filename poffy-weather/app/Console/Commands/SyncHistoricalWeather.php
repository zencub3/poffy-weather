<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Services\OpenMeteoService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class SyncHistoricalWeather extends Command
{
    protected $signature = 'weather:sync
        {--start=2021-01-01 : Start date}
        {--end=2025-12-31 : End date}
        {--location= : Specific PSGC code}
        {--force : Refresh existing records}';

    protected $description =
        'Synchronize historical weather for Cagayan locations';

    public function handle(
        OpenMeteoService $weatherService
    ): int {
        try {
            $start = CarbonImmutable::parse(
                $this->option('start')
            )->startOfDay();

            $end = CarbonImmutable::parse(
                $this->option('end')
            )->startOfDay();

        } catch (Throwable $e) {
            $this->error('Invalid date format.');

            return self::FAILURE;
        }

        if ($start->greaterThan($end)) {
            $this->error(
                'Start date must not exceed end date.'
            );

            return self::FAILURE;
        }

        $query = Location::query()
            ->where('province', 'Cagayan')
            ->orderBy('name');

        if ($this->option('location')) {
            $query->where(
                'psgc_code',
                $this->option('location')
            );
        }

        $locations = $query->get();

        if ($locations->isEmpty()) {
            $this->error('No matching locations found.');

            return self::FAILURE;
        }

        $expectedDays = (int) $start->diffInDays($end) + 1;

        $successful = 0;
        $failed = 0;
        $skipped = 0;
        $totalRecords = 0;

        $this->info('Poffy Historical Weather Synchronization');

        $this->info(
            "Period: {$start->toDateString()} to {$end->toDateString()}"
        );

        $this->info("Locations: {$locations->count()}");

        $this->newLine();

        foreach ($locations as $location) {
            $this->info("Processing: {$location->name}");

            try {
                if (
                    $location->latitude === null ||
                    $location->longitude === null
                ) {
                    throw new \RuntimeException(
                        'Missing geographic coordinates.'
                    );
                }

                $existing = $location->weatherRecords()
                    ->whereBetween('date', [
                        $start->toDateString(),
                        $end->toDateString(),
                    ])
                    ->count();

                if (
                    $existing === $expectedDays &&
                    !$this->option('force')
                ) {
                    $this->warn(
                        'Already synchronized. Skipping.'
                    );

                    $skipped++;

                    continue;
                }

                $count = $weatherService
                    ->syncHistoricalWeather(
                        $location,
                        $start->toDateString(),
                        $end->toDateString()
                    );

                $totalRecords += $count;
                $successful++;

                $this->info(
                    "Successfully synchronized {$count} records."
                );

                sleep(2);

            } catch (Throwable $e) {
                $failed++;

                $this->error(
                    "Failed: {$location->name}"
                );

                $this->error($e->getMessage());
            }
        }

        $this->newLine();

        $this->table(
            ['Result', 'Total'],
            [
                ['Successful locations', $successful],
                ['Skipped locations', $skipped],
                ['Failed locations', $failed],
                ['Records processed', $totalRecords],
            ]
        );

        return $failed === 0
            ? self::SUCCESS
            : self::FAILURE;
    }
}
