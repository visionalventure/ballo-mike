<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Seeds reference data only. No accounts and no countries are ever seeded. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
    }
}
