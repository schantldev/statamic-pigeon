<?php

namespace SchantlDev\Pigeon\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SchantlDev\Pigeon\Models\NewsletterList;
use Statamic\Support\Str;

class NewsletterListFactory extends Factory
{
    protected $model = NewsletterList::class;

    public function definition(): array
    {
        return [
            'list_id' => (string) Str::ulid(),
            'name' => fake()->unique()->word(),
            'description' => null,
        ];
    }
}
