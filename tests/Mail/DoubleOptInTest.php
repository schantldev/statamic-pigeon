<?php

use SchantlDev\Pigeon\Mail\DoubleOptIn;
use SchantlDev\Pigeon\Models\Subscriber;

beforeEach(function () {
    fakeAddonSettings();
});

it('is sent to the subscriber', function () {
    $subscriber = Subscriber::factory()->create(['email' => 'jane@example.com']);

    $mailable = new DoubleOptIn($subscriber)->build();

    expect($mailable->hasTo($subscriber->email))->toBeTrue();
});

it('contains the activation link in the view data', function () {
    $subscriber = Subscriber::factory()->create(['email' => 'jane@example.com']);

    $mailable = new DoubleOptIn($subscriber)->build();

    expect($mailable->activateSubscription ?? null)->toEqual($subscriber->activateSubscriptionLink());
});
