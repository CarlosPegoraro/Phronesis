<?php

namespace Database\Factories;

use App\Models\AcademicArea;
use App\Models\Community;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Community> */
class CommunityFactory extends Factory
{
    protected $model = Community::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->sentence(2), 'slug' => fake()->unique()->slug(), 'description' => fake()->paragraph(), 'academic_area_id' => AcademicArea::firstOrCreate(['slug' => 'demo'], ['name' => 'Área de demonstração'])->id];
    }
}
