<?php

namespace App\Console\Commands;

use Database\Seeders\LocationSeeder;
use Illuminate\Console\Command;

class SeedPredefinedLocations extends Command
{
    protected $signature = 'locations:seed';

    protected $description = 'Seed locations from database/data/world_locations.php';

    public function handle(): int
    {
        $seeder = $this->laravel->make(LocationSeeder::class);
        $seeder->setCommand($this);
        $seeder->run();

        return self::SUCCESS;
    }
}
