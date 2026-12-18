<?php

use Illuminate\Support\Facades\Mail;
use SchantlDev\Pigeon\Jobs\SendPreviewNewsletters;
use SchantlDev\Pigeon\Mail\NewsletterPreview;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;

beforeEach(function () {
    fakeAddonSettings();
    Mail::fake();
});

it('sends a preview to the given addresses', function () {
    (new SendPreviewNewsletters(Newsletter::factory()->create(), collect([
        'first@example.com',
        'second@example.com',
    ])))->handle();

    Mail::assertQueued(NewsletterPreview::class, 2);
    Mail::assertQueued(fn (NewsletterPreview $mailable) => previewRecipient($mailable) === 'first@example.com');
    Mail::assertQueued(fn (NewsletterPreview $mailable) => previewRecipient($mailable) === 'second@example.com');
});

it('sends a preview to all active test subscribers when no addresses are given', function () {
    Subscriber::factory()->create(['email' => 'active-tester@example.com', 'tester' => true]);
    Subscriber::factory()->create(['email' => 'inactive-tester@example.com', 'tester' => true, 'active' => false]);
    Subscriber::factory()->create(['email' => 'active-non-tester@example.com']);

    (new SendPreviewNewsletters(Newsletter::factory()->create()))->handle();

    Mail::assertQueued(NewsletterPreview::class, 1);
    Mail::assertQueued(fn (NewsletterPreview $mailable) => previewRecipient($mailable) === 'active-tester@example.com');
    Mail::assertNotQueued(fn (NewsletterPreview $mailable) => previewRecipient($mailable) === 'inactive-tester@example.com');
    Mail::assertNotQueued(fn (NewsletterPreview $mailable) => previewRecipient($mailable) === 'active-non-tester@example.com');
});
