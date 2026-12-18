<?php

use Illuminate\Support\Facades\Mail;
use SchantlDev\Pigeon\Jobs\SendNewsletterChunk;
use SchantlDev\Pigeon\Mail\Newsletter as NewsletterMailable;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterSubscriberSend;
use SchantlDev\Pigeon\Models\Subscriber;

beforeEach(function () {
    fakeAddonSettings();
    Mail::fake();
});

it('queues one mail per subscriber at the sendout time', function () {
    $newsletter = Newsletter::factory()->create();
    $first = Subscriber::factory()->create(['email' => 'one@example.com']);
    $second = Subscriber::factory()->create(['email' => 'two@example.com']);
    $sendoutTime = now()->addHour();

    (new SendNewsletterChunk($newsletter, [$first->id, $second->id], $sendoutTime))->handle();

    Mail::assertQueued(NewsletterMailable::class, 2);
    Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'one@example.com');
    Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'two@example.com');
    Mail::assertQueued(NewsletterMailable::class, fn (NewsletterMailable $mailable) => $mailable->newsletter->is($newsletter));
});

it('claims every subscriber before the mail is queued', function () {
    $newsletter = Newsletter::factory()->create();
    $first = Subscriber::factory()->create(['email' => 'one@example.com']);
    $second = Subscriber::factory()->create(['email' => 'two@example.com']);

    (new SendNewsletterChunk($newsletter, [$first->id, $second->id], now()))->handle();

    $sends = $newsletter->sends()->get();

    expect($sends)->toHaveCount(2);
    expect($sends->every(
        fn (NewsletterSubscriberSend $send) => $send->status === NewsletterSubscriberSend::STATUS_SENT
            && $send->claimed_at !== null
            && $send->sent_at !== null
    ))->toBeTrue();
});

it('skips subscribers that are already claimed for this newsletter', function () {
    $newsletter = Newsletter::factory()->create();
    $claimed = Subscriber::factory()->create(['email' => 'claimed@example.com']);
    $fresh = Subscriber::factory()->create(['email' => 'fresh@example.com']);

    // Simulates a claim left behind by a retried or duplicate batch.
    NewsletterSubscriberSend::factory()->for($newsletter)->for($claimed)->create();

    (new SendNewsletterChunk($newsletter, [$claimed->id, $fresh->id], now()))->handle();

    Mail::assertQueued(NewsletterMailable::class, 1);
    Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'fresh@example.com');
    Mail::assertNotQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'claimed@example.com');
});

it('skips subscribers that already received this newsletter', function () {
    $newsletter = Newsletter::factory()->create();
    $sent = Subscriber::factory()->create(['email' => 'sent@example.com']);

    NewsletterSubscriberSend::factory()->sent()->for($newsletter)->for($sent)->create();

    (new SendNewsletterChunk($newsletter, [$sent->id], now()))->handle();

    Mail::assertNothingQueued();
});

it('does not confirm a claim for a subscriber that no longer exists', function () {
    $newsletter = Newsletter::factory()->create();
    $existing = Subscriber::factory()->create(['email' => 'existing@example.com']);

    (new SendNewsletterChunk($newsletter, [$existing->id, 999999], now()))->handle();

    Mail::assertQueued(NewsletterMailable::class, 1);
    Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'existing@example.com');

    expect($newsletter->sends()
        ->where('subscriber_id', $existing->id)
        ->where('status', NewsletterSubscriberSend::STATUS_SENT)
        ->exists())->toBeTrue()
        // A claim for a subscriber that no longer exists is never confirmed.
        ->and($newsletter->sends()
            ->where('subscriber_id', 999999)
            ->where('status', NewsletterSubscriberSend::STATUS_SENT)
            ->exists())->toBeFalse();
});

it('queues no mails when no subscriber could be claimed', function () {
    $newsletter = Newsletter::factory()->create();
    $sent = Subscriber::factory()->create();

    NewsletterSubscriberSend::factory()->sent()->for($newsletter)->for($sent)->create();

    (new SendNewsletterChunk($newsletter, [$sent->id], now()))->handle();

    Mail::assertNothingQueued();
    expect($newsletter->sends()->where('status', NewsletterSubscriberSend::STATUS_CLAIMED)->exists())->toBeFalse();
});
