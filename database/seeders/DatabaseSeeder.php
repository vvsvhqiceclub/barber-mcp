<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Service;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Service::exists()) {
            return;
        }

        Service::insert([
            ['name' => 'Haircut', 'minutes' => 30, 'price_cents' => 2500],
            ['name' => 'Beard trim', 'minutes' => 30, 'price_cents' => 1500],
            ['name' => 'Haircut and beard', 'minutes' => 60, 'price_cents' => 3500],
        ]);

        Barber::insert([['name' => 'Marks'], ['name' => 'Toms'], ['name' => 'Anna']]);
    }
}
