<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookEdition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BookEdition> */
class BookEditionFactory extends Factory
{
    protected $model = BookEdition::class;

    public function definition(): array
    {
        return ['book_id' => Book::factory(), 'publisher' => 'Editora de teste', 'year' => 2024];
    }
}
