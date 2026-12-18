<?php

use SchantlDev\Pigeon\Actions\ActivateSubscriber;
use SchantlDev\Pigeon\Models\Subscriber;

it('activates an inactive subscriber', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => false]);

    (new ActivateSubscriber)($subscriber);

    expect($subscriber->refresh()->active)->toBeTrue();
});

it('keeps an already active subscriber active', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => true]);

    (new ActivateSubscriber)($subscriber);

    expect($subscriber->refresh()->active)->toBeTrue();
});

it('will not activate a deleted subscriber', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => false]);

    $subscriber->delete();

    $trashed = Subscriber::withTrashed()->find($subscriber->id);

    (new ActivateSubscriber)($trashed);

    expect($trashed->refresh()->active)->toBeFalse();
});
