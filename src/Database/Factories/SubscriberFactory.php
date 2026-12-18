<?php

namespace SchantlDev\Pigeon\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SchantlDev\Pigeon\Models\Subscriber;
use Statamic\Support\Str;

class SubscriberFactory extends Factory
{
    protected $model = Subscriber::class;

    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'security_token' => (string) Str::ulid(),
            'active' => true,
            'tester' => false,
        ];
    }
}
