<?php

use SchantlDev\Pigeon\Actions\Unsubscribe;
use SchantlDev\Pigeon\Models\Subscriber;

it('deactivates an active subscriber', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => true]);

    (new Unsubscribe)($subscriber);

    expect($subscriber->refresh()->active)->toBeFalse();
});

it('keeps an already inactive subscriber inactive', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => false]);

    (new Unsubscribe)($subscriber);

    expect($subscriber->refresh()->active)->toBeFalse();
});
