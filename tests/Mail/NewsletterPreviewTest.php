<?php

use SchantlDev\Pigeon\Mail\NewsletterPreview;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;

beforeEach(function () {
    fakeAddonSettings();
});

it('is sent to the given address', function () {
    $mailable = (new NewsletterPreview(Newsletter::factory()->create(), 'preview@example.com'))->build();

    expect($mailable->hasTo('preview@example.com'))->toBeTrue();
});

it('is marked as a newsletter preview', function () {
    $mailable = (new NewsletterPreview(Newsletter::factory()->create(), 'preview@example.com'))->build();

    expect($mailable->newsletterType)->toBe('newsletter_preview');
});

it('inits the subscriber links if the email is for an subscriber', function () {
    $subscriber = Subscriber::factory()->create(['email' => 'jane@example.com']);

    $mailable = (new NewsletterPreview(Newsletter::factory()->create(), $subscriber->email))->build();

    expect($mailable->newsletterType)->toBe('newsletter');
    expect($mailable->activateSubscription)->toBe($subscriber->activateSubscriptionLink());
    expect($mailable->cancelSubscription)->toBe($subscriber->cancelSubscriptionLink());
    expect($mailable->cancelSubscriptionOneClick)->toBe($subscriber->cancelSubscriptionOneClickLink());
    expect($mailable->manageSubscription)->toBe($subscriber->manageSubscriptionLink());
});
