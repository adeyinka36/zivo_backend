<?php

namespace Database\Seeders;

use App\Data\PredefinedLocations;
use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach (PredefinedLocations::records() as $row) {
            $location = Location::firstOrCreate(
                [
                    'region_name' => $row['city'],
                    'country' => $row['country'],
                ],
                [
                    'continent' => $row['continent'],
                    'country_code' => $row['country_code'] !== '' ? $row['country_code'] : null,
                    'latitude' => $row['latitude'],
                    'longitude' => $row['longitude'],
                    'timezone' => 'UTC',
                ]
            );

            if ($location->wasRecentlyCreated) {
                $created++;
                continue;
            }

            $updates = [];
            if ($location->continent !== $row['continent']) {
                $updates['continent'] = $row['continent'];
            }
            if (! $location->country_code && $row['country_code'] !== '') {
                $updates['country_code'] = $row['country_code'];
            }
            if ((float) $location->latitude == 0.0 && $row['latitude'] != 0.0) {
                $updates['latitude'] = $row['latitude'];
                $updates['longitude'] = $row['longitude'];
            }

            if ($updates === []) {
                $skipped++;
                continue;
            }

            $location->update($updates);
            $updated++;
        }

        Cache::forget('locations_hierarchical');

        $this->command?->info("Locations: {$created} created, {$updated} updated, {$skipped} unchanged.");
    }
}
