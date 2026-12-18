<?php

namespace SchantlDev\Pigeon\Jobs;

use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterSubscriberSend;
use SchantlDev\Pigeon\Models\Subscriber;

/**
 * Starts the sendout of a newsletter.
 *
 * This job is only the orchestrator: it stores the sendout state and chunks the recipients into small chunk jobs
 * (see SendNewsletterChunk) within one batch, so a large recipient list cannot time out a single queue worker.
 */
class SendNewsletter implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(
        private Newsletter $newsletter,
        private readonly ?Collection $lists,
        private readonly Carbon $sendoutTime
    ) {
        // ignore
    }

    public function handle(): void
    {
        $this->ensureJobBatchesTableExists();

        $jobs = DB::transaction(function () {
            /*
             * A sendout is unique: locking the row guarantees a retried job or a double-clicked send button cannot
             * start a second batch. Should a duplicate batch slip through the race window between dispatch and batch_id
             * anyway, the per-subscriber claims in SendNewsletterChunk still prevent anyone from being mailed twice.
             */
            $newsletter = Newsletter::query()
                ->whereKey($this->newsletter->id)
                ->lockForUpdate()
                ->first();

            if (! $newsletter || $newsletter->batch_id) {
                return null;
            }

            $query = Subscriber::whereActive();

            if ($this->lists?->isNotEmpty()) {
                $query->whereAttachedTo($this->lists, 'lists');
            }

            $newsletter->sendout_count = $query->count();
            $newsletter->sent_at = $this->sendoutTime;

            if ($this->lists?->isNotEmpty()) {
                $newsletter->sendout_settings = [
                    ...($newsletter->sendout_settings ?? []),
                    'lists' => $this->lists->pluck('name', 'list_id')->all(),
                ];
            }

            // Unconfirmed claims from a previously failed sendout are re-opened, so the affected subscribers get another chance.
            NewsletterSubscriberSend::query()
                ->where('newsletter_id', $newsletter->id)
                ->where('status', NewsletterSubscriberSend::STATUS_CLAIMED)
                ->delete();

            $newsletter->save();

            return $this->makeChunkJobs($query, $newsletter);
        });

        if ($jobs === null || $jobs === []) {
            return;
        }

        $batch = Bus::batch($jobs)
            ->name("Newsletter sendout {$this->newsletter->id}: {$this->newsletter->subject}")
            ->catch(function (Batch $batch) {
                $this->markSendoutFailed();
            })
            ->dispatch();

        Newsletter::query()
            ->whereKey($this->newsletter->id)
            ->update(['batch_id' => $batch->id]);
    }

    private function ensureJobBatchesTableExists(): void
    {
        if (Schema::hasTable('job_batches')) {
            return;
        }

        throw new RuntimeException('The job_batches table is required to send newsletters.
        Run "php artisan queue:batches-table" and "php artisan migrate" to create it.'
        );
    }

    private function makeChunkJobs(Builder $query, Newsletter $newsletter): array
    {
        $chunkSize = config('pigeon.sendout.chunk_size', 250);
        $jobs = [];

        $query->chunkById($chunkSize, function (Collection $subscribers) use (&$jobs, $newsletter) {
            $jobs[] = new SendNewsletterChunk(
                $newsletter,
                $subscribers->pluck('id')->all(),
                $this->sendoutTime
            );
        });

        return $jobs;
    }

    private function markSendoutFailed(): void
    {
        $this->newsletter->refresh();

        $this->newsletter->sendout_settings = [
            ...($newsletter->sendout_settings ?? []),
            'sendout_failed' => true,
        ];
        $this->newsletter->save();
    }
}
