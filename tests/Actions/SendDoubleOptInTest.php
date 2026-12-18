<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SchantlDev\Pigeon\Actions\SendDoubleOptIn;
use SchantlDev\Pigeon\Mail\DoubleOptIn;
use SchantlDev\Pigeon\Models\Subscriber;

it('sends the double opt-in mail to the subscriber', function () {
    Mail::fake();

    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => Str::ulid()->toString(), 'active' => false]);

    (new SendDoubleOptIn)($subscriber);

    Mail::assertSent(DoubleOptIn::class, fn (DoubleOptIn $mail) => $mail->build()->hasTo($subscriber->email));
});
