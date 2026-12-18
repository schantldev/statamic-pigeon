<?php

namespace SchantlDev\Pigeon\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SchantlDev\Pigeon\Models\Newsletter;

class NewsletterFactory extends Factory
{
    protected $model = Newsletter::class;

    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(),
            'newsletter_builder' => [],
            'sendout_settings' => null,
        ];
    }
}
