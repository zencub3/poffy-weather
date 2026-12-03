<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Services\GeocodingService;
use Illuminate\Console\Command;
use Exception;

class MapLocationCoordinates extends Command
{
    protected $signature = 'locations:map';

    protected $description =
        'Review and map coordinates for Cagayan locations';

    public function handle(
        GeocodingService $geocoding
    ): int {
        $locations = Location::query()
            ->where('province', 'Cagayan')
            ->where(function ($query) {
                $query->whereNull('latitude')
                    ->orWhereNull('longitude');
            })
            ->orderBy('name')
            ->get();

        $mapped = 0;

        foreach ($locations as $location) {
            $this->newLine();
            $this->info("Searching: {$location->name}");

            try {
                $results = $geocoding->search(
                    $location->name
                );

                if ($results->isEmpty()) {
                    $this->warn(
                        'No validated candidate. Skipping.'
                    );

                    continue;
                }

                $options = $results->map(
                    function ($result) {
                        return sprintf(
                            '%s | %s | %s | %s, %s',
                            $result['name'],
                            $result['admin2'],
                            $result['feature_code'] ?? 'Unknown',
                            $result['latitude'],
                            $result['longitude']
                        );
                    }
                )->all();

                $options[] = 'Skip';

                $selected = $this->choice(
                    'Select the verified location',
                    $options,
                    count($options) - 1
                );

                if ($selected === 'Skip') {
                    continue;
                }

                $index = array_search(
                    $selected,
                    $options,
                    true
                );

                $result = $results->get($index);

                if (!$this->confirm(
                    'Save these coordinates?',
                    false
                )) {
                    continue;
                }

                $location->update([
                    'latitude' => $result['latitude'],
                    'longitude' => $result['longitude'],
                ]);

                $mapped++;

                $this->info('Coordinates saved.');

            } catch (Exception $e) {
                $this->error($e->getMessage());
            }
        }

        $remaining = Location::query()
            ->where('province', 'Cagayan')
            ->where(function ($query) {
                $query->whereNull('latitude')
                    ->orWhereNull('longitude');
            })
            ->count();

        $this->newLine();
        $this->info("Newly mapped locations: {$mapped}");
        $this->info("Remaining locations: {$remaining}");

        return $remaining === 0
            ? self::SUCCESS
            : self::FAILURE;
    }
}
