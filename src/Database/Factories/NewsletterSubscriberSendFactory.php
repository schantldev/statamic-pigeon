<?php

namespace SchantlDev\Pigeon\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SchantlDev\Pigeon\Models\NewsletterSubscriberSend;

class NewsletterSubscriberSendFactory extends Factory
{
    protected $model = NewsletterSubscriberSend::class;

    public function definition(): array
    {
        return [
            'status' => NewsletterSubscriberSend::STATUS_CLAIMED,
            'claimed_at' => now(),
        ];
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => NewsletterSubscriberSend::STATUS_SENT,
            'sent_at' => now(),
        ]);
    }
}
