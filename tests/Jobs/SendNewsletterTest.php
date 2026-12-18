<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use SchantlDev\Pigeon\Jobs\SendNewsletter;
use SchantlDev\Pigeon\Mail\Newsletter as NewsletterMailable;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;

beforeEach(function () {
    fakeAddonSettings();
    Mail::fake();
});

describe('recipient selection', function () {
    it('sends to all active subscribers when no lists are selected', function () {
        Subscriber::factory()->create(['email' => 'active-one@example.com']);
        Subscriber::factory()->create(['email' => 'active-two@example.com']);
        Subscriber::factory()->create(['email' => 'inactive@example.com', 'active' => false]);

        (new SendNewsletter(Newsletter::factory()->create(), collect(), now()))->handle();

        Mail::assertQueued(NewsletterMailable::class, 2);
        Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'active-one@example.com');
        Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'active-two@example.com');
        Mail::assertNotQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'inactive@example.com');
    });

    it('sends only to active subscribers of the selected lists', function () {
        $listA = NewsletterList::factory()->create(['name' => 'List A']);
        $listB = NewsletterList::factory()->create(['name' => 'List B']);

        $inListA = Subscriber::factory()->create(['email' => 'in-list-a@example.com']);
        $inListA->lists()->attach($listA->id);

        $inListB = Subscriber::factory()->create(['email' => 'in-list-b@example.com']);
        $inListB->lists()->attach($listB->id);

        Subscriber::factory()->create(['email' => 'no-list@example.com']);

        $inactiveInListA = Subscriber::factory()->create(['email' => 'inactive-in-list-a@example.com', 'active' => false]);
        $inactiveInListA->lists()->attach($listA->id);

        (new SendNewsletter(Newsletter::factory()->create(), NewsletterList::findMany([$listA->id]), now()))->handle();

        Mail::assertQueued(NewsletterMailable::class, 1);
        Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'in-list-a@example.com');
        Mail::assertNotQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'in-list-b@example.com');
        Mail::assertNotQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'no-list@example.com');
        Mail::assertNotQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'inactive-in-list-a@example.com');
    });

    it('does not queue mails when there are no recipients', function () {
        (new SendNewsletter(Newsletter::factory()->create(), collect(), now()))->handle();

        Mail::assertNothingQueued();
    });
});

describe('newsletter state after sendout', function () {
    it('stores the recipient count in sendout_count', function () {
        Subscriber::factory()->create(['email' => 'one@example.com']);
        Subscriber::factory()->create(['email' => 'two@example.com']);
        $newsletter = Newsletter::factory()->create();

        (new SendNewsletter($newsletter, collect(), now()))->handle();

        expect($newsletter->fresh()->sendout_count)->toBe(2);
    });

    it('stores the sendout time in sent_at', function () {
        $sendoutTime = Carbon::parse('2026-12-01 12:00:00');
        Subscriber::factory()->create();
        $newsletter = Newsletter::factory()->create();

        (new SendNewsletter($newsletter, collect(), $sendoutTime))->handle();

        expect($newsletter->fresh()->sent_at->equalTo($sendoutTime))->toBeTrue();
    });

    it('stores the selected list names in sendout_settings', function () {
        $listA = NewsletterList::factory()->create(['name' => 'List A']);
        $listB = NewsletterList::factory()->create(['name' => 'List B']);
        Subscriber::factory()->create();
        $newsletter = Newsletter::factory()->create();

        (new SendNewsletter($newsletter, NewsletterList::findMany([$listA->id, $listB->id]), now()))->handle();

        expect($newsletter->fresh()->sendout_settings)->toBe([
            'lists' => [$listA->list_id => 'List A', $listB->list_id => 'List B'],
        ]);
    });

    it('keeps the utm settings when storing the list names', function () {
        $list = NewsletterList::factory()->create(['name' => 'List A']);
        Subscriber::factory()->create();
        $newsletter = Newsletter::factory()->create([
            'sendout_settings' => [
                'use_tracking_links' => true,
                'utm_source' => 'newsletter',
                'utm_campaign' => 'december-edition',
            ],
        ]);

        (new SendNewsletter($newsletter, NewsletterList::findMany([$list->id]), now()))->handle();

        expect($newsletter->fresh()->sendout_settings)->toBe([
            'use_tracking_links' => true,
            'utm_source' => 'newsletter',
            'utm_campaign' => 'december-edition',
            'lists' => [$list->list_id => 'List A'],
        ]);
    });

    it('does not store list names when sending to all subscribers', function () {
        Subscriber::factory()->create();
        $newsletter = Newsletter::factory()->create([
            'sendout_settings' => [
                'use_tracking_links' => true,
                'utm_source' => 'newsletter',
            ],
        ]);

        (new SendNewsletter($newsletter, collect(), now()))->handle();

        expect($newsletter->fresh()->sendout_settings)->toBe([
            'use_tracking_links' => true,
            'utm_source' => 'newsletter',
        ]);
    });
});

describe('mail delivery', function () {
    it('queues one mail per subscriber at the sendout time', function () {
        Subscriber::factory()->create(['email' => 'one@example.com']);
        Subscriber::factory()->create(['email' => 'two@example.com']);

        (new SendNewsletter(Newsletter::factory()->create(), collect(), now()->addHour()))->handle();

        Mail::assertQueued(NewsletterMailable::class, 2);
        Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'one@example.com');
        Mail::assertQueued(fn (NewsletterMailable $mailable) => $mailable->subscriber->email === 'two@example.com');
    });
});
