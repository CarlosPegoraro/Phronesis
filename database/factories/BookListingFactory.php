<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BookListing> */
class BookListingFactory extends Factory
{
    protected $model = BookListing::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'book_id' => Book::factory(), 'slug' => fake()->unique()->slug(), 'description' => 'Exemplar de teste, sem oferta comercial.', 'price_cents' => 3500, 'condition' => 'good', 'city' => 'São Paulo', 'state' => 'SP', 'pickup' => true, 'shipping' => false, 'status' => 'active'];
    }
}
