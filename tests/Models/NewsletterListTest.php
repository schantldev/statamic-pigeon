<?php

use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;

it('can have many subscribers', function () {
    $list = NewsletterList::create(['list_id' => 'newsletter', 'name' => 'Newsletter']);

    $jane = Subscriber::create([
        'email' => 'jane@example.com',
        'security_token' => 'token-jane',
        'active' => true,
    ]);

    $john = Subscriber::create([
        'email' => 'john@example.com',
        'security_token' => 'token-john',
        'active' => true,
    ]);

    $list->subscribers()->attach([$jane->id, $john->id]);

    $subscribers = $list->subscribers()->orderBy('email')->get();

    expect($subscribers)->toHaveCount(2);
    expect($subscribers->pluck('email')->all())->toBe(['jane@example.com', 'john@example.com']);
});
