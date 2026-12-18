<?php

use SchantlDev\Pigeon\Actions\UpdateSubscriber;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;

it('fills and saves the given data', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => true]);

    (new UpdateSubscriber)($subscriber, ['email' => 'jane.doe@example.com', 'tester' => true], null);

    $subscriber->refresh();

    expect($subscriber->email)->toBe('jane.doe@example.com');
    expect($subscriber->tester)->toBeTrue();
});

it('syncs the given newsletter lists', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => true]);
    $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A']);
    $listB = NewsletterList::create(['list_id' => 'list-b', 'name' => 'List B']);

    (new UpdateSubscriber)($subscriber, [], [$listA->id, $listB->id]);

    expect($subscriber->lists()->pluck('newsletter_lists.id')->all())->toBe([$listA->id, $listB->id]);
});

it('does not touch the newsletter lists when none are given', function () {
    $subscriber = Subscriber::create(['email' => 'jane@example.com', 'security_token' => 'token', 'active' => true]);
    $listA = NewsletterList::create(['list_id' => 'list-a', 'name' => 'List A']);
    $subscriber->lists()->attach($listA->id);

    (new UpdateSubscriber)($subscriber, ['tester' => true], null);

    expect($subscriber->lists()->pluck('newsletter_lists.id')->all())->toBe([$listA->id]);
});
