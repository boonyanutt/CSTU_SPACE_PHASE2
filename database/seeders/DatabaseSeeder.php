<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        // Seed shared reference data only.
        $this->call([
            \Database\Seeders\RelationshipWithProjectsSeeder::class,
            \Database\Seeders\UserRoleSeeder::class,
            \Database\Seeders\SubjectSeeder::class,
            \Database\Seeders\EvaluationCriteriaSeeder::class,
        ]);
    }
}
