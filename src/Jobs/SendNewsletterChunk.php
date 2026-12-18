<?php

namespace SchantlDev\Pigeon\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use SchantlDev\Pigeon\Mail\Newsletter as NewsletterMailable;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterSubscriberSend;
use SchantlDev\Pigeon\Models\Subscriber;

/**
 * Sends a newsletter to a chunk of subscribers.
 */
#[Tries(3)]
#[Backoff([60, 300])]
#[Timeout(120)]
class SendNewsletterChunk implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(
        private Newsletter $newsletter,
        public readonly array $subscriberIds,
        private readonly Carbon $sendoutTime
    ) {
        // ignore
    }

    public function handle(): void
    {
        $claimedSubscriberIds = $this->claimSubscribersForSendout();

        if ($claimedSubscriberIds === []) {
            return;
        }

        $subscribers = Subscriber::query()
            ->whereIntegerInRaw('id', $claimedSubscriberIds)
            ->get();

        foreach ($subscribers as $subscriber) {
            Mail::later($this->sendoutTime, new NewsletterMailable($this->newsletter, $subscriber));
        }

        NewsletterSubscriberSend::query()
            ->where('newsletter_id', $this->newsletter->id)
            ->whereIntegerInRaw('subscriber_id', $subscribers->pluck('id')->all())
            ->update([
                'status' => NewsletterSubscriberSend::STATUS_SENT,
                'sent_at' => now(),
            ]);
    }

    /**
     * Claim the chunk's subscribers for this newsletter.
     *
     * Returns the ids of the subscribers this job is actually responsible for:
     * freshly claimed ones, while already claimed or already sent subscribers are left to whoever claimed them.
     * Claims are attributed to a per-run token (the dispatching batch id, or a random uuid when run outside of a batch),
     * so a concurrent or retried run can never pick up claims that belong to another one.
     */
    private function claimSubscribersForSendout(): array
    {
        $token = $this->batch()?->id ?? (string) Str::uuid();

        $claimed = NewsletterSubscriberSend::query()->insertOrIgnore(
            array_map(
                fn (int $subscriberId) => [
                    'newsletter_id' => $this->newsletter->id,
                    'subscriber_id' => $subscriberId,
                    'status' => NewsletterSubscriberSend::STATUS_CLAIMED,
                    'batch_id' => $token,
                    'claimed_at' => now(),
                ],
                $this->subscriberIds
            )
        );

        if ($claimed === count($this->subscriberIds)) {
            return $this->subscriberIds;
        }

        return NewsletterSubscriberSend::query()
            ->where('newsletter_id', $this->newsletter->id)
            ->whereIntegerInRaw('subscriber_id', $this->subscriberIds)
            ->where('status', NewsletterSubscriberSend::STATUS_CLAIMED)
            ->where('batch_id', $token)
            ->pluck('subscriber_id')
            ->all();
    }
}
