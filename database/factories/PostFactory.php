<?php

namespace Database\Factories;

use App\Models\AcademicArea;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'community_id' => Community::factory(), 'academic_area_id' => AcademicArea::firstOrCreate(['slug' => 'demo'], ['name' => 'Área de demonstração'])->id, 'type' => 'discussion', 'title' => fake()->sentence(), 'slug' => fake()->unique()->slug(), 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Conteúdo original de teste.']]]]], 'search_text' => 'Conteúdo original de teste.', 'status' => 'published', 'visibility' => 'public', 'published_at' => now()];
    }
}
