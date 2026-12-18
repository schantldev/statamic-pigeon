<?php

use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use SchantlDev\Pigeon\Jobs\SendNewsletter;
use SchantlDev\Pigeon\Jobs\SendNewsletterChunk;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\NewsletterSubscriberSend;
use SchantlDev\Pigeon\Models\Subscriber;

beforeEach(function () {
    fakeAddonSettings();
    Mail::fake();
    Bus::fake();
});

describe('recipient selection', function () {
    it('dispatches chunks to all active subscribers when no lists are selected', function () {
        $activeOne = Subscriber::factory()->create(['email' => 'active-one@example.com']);
        $activeTwo = Subscriber::factory()->create(['email' => 'active-two@example.com']);
        Subscriber::factory()->create(['email' => 'inactive@example.com', 'active' => false]);

        (new SendNewsletter(Newsletter::factory()->create(), collect(), now()))->handle();

        Bus::assertBatched(fn (PendingBatch $batch) => batchContainsExactly($batch, [$activeOne->id, $activeTwo->id]));
    });

    it('dispatches chunks only to active subscribers of the selected lists', function () {
        $listA = NewsletterList::factory()->create(['name' => 'List A']);
        $listB = NewsletterList::factory()->create(['name' => 'List B']);

        $inListA = Subscriber::factory()->create(['email' => 'in-list-a@example.com']);
        $inListA->lists()->attach($listA->id);

        $inListB = Subscriber::factory()->create(['email' => 'in-list-b@example.com']);
        $inListB->lists()->attach($listB->id);

        $noList = Subscriber::factory()->create(['email' => 'no-list@example.com']);

        $inactiveInListA = Subscriber::factory()->create(['email' => 'inactive-in-list-a@example.com', 'active' => false]);
        $inactiveInListA->lists()->attach($listA->id);

        (new SendNewsletter(Newsletter::factory()->create(), NewsletterList::findMany([$listA->id]), now()))->handle();

        Bus::assertBatched(fn (PendingBatch $batch) => batchContainsExactly($batch, [$inListA->id]));
        Bus::assertBatched(fn (PendingBatch $batch) => ! batchContains($batch, [$inListB->id, $noList->id, $inactiveInListA->id]));
    });

    it('does not dispatch a batch when there are no recipients', function () {
        $newsletter = Newsletter::factory()->create();

        (new SendNewsletter($newsletter, collect(), now()))->handle();

        Bus::assertNothingBatched();
        expect($newsletter->fresh()->sendout_count)->toBe(0);
    });

    it('ignores soft deleted subscribers', function () {
        $active = Subscriber::factory()->create(['email' => 'active@example.com']);
        $deleted = Subscriber::factory()->create(['email' => 'deleted@example.com', 'deleted_at' => now()]);

        $newsletter = Newsletter::factory()->create();

        (new SendNewsletter($newsletter, collect(), now()))->handle();

        expect($newsletter->fresh()->sendout_count)->toBe(1);
        Bus::assertBatched(fn (PendingBatch $batch) => batchContainsExactly($batch, [$active->id]));
        Bus::assertBatched(fn (PendingBatch $batch) => ! batchContains($batch, [$deleted->id]));
    });
});

describe('chunking', function () {
    it('splits large recipient lists into multiple chunk jobs', function () {
        config()->set('pigeon.sendout.chunk_size', 2);

        $first = Subscriber::factory()->create(['email' => 'one@example.com']);
        $second = Subscriber::factory()->create(['email' => 'two@example.com']);
        $third = Subscriber::factory()->create(['email' => 'three@example.com']);

        (new SendNewsletter(Newsletter::factory()->create(), collect(), now()))->handle();

        Bus::assertBatched(function (PendingBatch $batch) use ($first, $second, $third) {
            expect($batch->jobs)->toHaveCount(2);

            expect($batch->jobs[0])->toBeInstanceOf(SendNewsletterChunk::class)
                ->and($batch->jobs[0]->subscriberIds)->toBe([$first->id, $second->id])
                ->and($batch->jobs[1]->subscriberIds)->toBe([$third->id]);

            return true;
        });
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

describe('sendout uniqueness', function () {
    it('requires the job_batches table to be present', function () {
        Schema::dropIfExists('job_batches');

        expect(fn () => (new SendNewsletter(Newsletter::factory()->create(), collect(), now()))->handle())
            ->toThrow(RuntimeException::class, 'Run "php artisan queue:batches-table" and "php artisan migrate" to create it.');
    });

    it('does not start a second sendout when a batch was already started', function () {
        Subscriber::factory()->create();
        $newsletter = Newsletter::factory()->create(['batch_id' => 'existing-batch']);

        (new SendNewsletter($newsletter, collect(), now()))->handle();

        Bus::assertNothingBatched();
        expect($newsletter->fresh()->sendout_count)->toBeNull();
    });

    it('re-opens unconfirmed claims of a previous failed sendout', function () {
        $newsletter = Newsletter::factory()->create();
        $stale = Subscriber::factory()->create(['email' => 'stale@example.com']);
        $sent = Subscriber::factory()->create(['email' => 'sent@example.com']);

        NewsletterSubscriberSend::factory()->for($newsletter)->for($stale)->create();
        NewsletterSubscriberSend::factory()->sent()->for($newsletter)->for($sent)->create(['sent_at' => now()->subHour()]);

        (new SendNewsletter($newsletter, collect(), now()))->handle();

        expect($newsletter->sends()->where('subscriber_id', $stale->id)->exists())->toBeFalse()
            ->and($newsletter->sends()->where('subscriber_id', $sent->id)->where('status', 'sent')->exists())->toBeTrue();

        Bus::assertBatched(fn (PendingBatch $batch) => batchContainsExactly($batch, [$stale->id, $sent->id]));
    });
});

/**
 * Whether the pending batch contains exactly one chunk job with the given
 * subscriber ids.
 */
function batchContainsExactly(PendingBatch $batch, array $subscriberIds): bool
{
    return $batch->jobs->count() === 1
        && $batch->jobs[0] instanceof SendNewsletterChunk
        && $batch->jobs[0]->subscriberIds === $subscriberIds;
}

/**
 * Whether the pending batch contains the given subscriber ids.
 */
function batchContains(PendingBatch $batch, array $subscriberIds): bool
{
    return $batch->jobs->contains(
        fn (SendNewsletterChunk $job) => array_intersect($job->subscriberIds, $subscriberIds) !== []
    );
}
