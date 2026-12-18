<?php

namespace SchantlDev\Pigeon\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use SchantlDev\Pigeon\Mail\Newsletter as NewsletterMailable;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;

class SendNewsletter implements ShouldQueue
{
    use Queueable, Dispatchable;

    public function __construct(
        private Newsletter $newsletter,
        private readonly ?Collection $lists,
        private readonly Carbon $sendoutTime
    )
    {
        // ignore
    }

    public function handle(): void
    {
        $subscribers = null;

        if ($this->lists?->isNotEmpty()) {
            $subscribers = Subscriber::whereActive()->whereAttachedTo($this->lists, 'lists')->get();
        } else {
            $subscribers = Subscriber::whereActive()->get();
        }

        $this->newsletter->sendout_count = $subscribers->count();
        $this->newsletter->sent_at = $this->sendoutTime;

        if ($this->lists?->isNotEmpty()) {
            $this->newsletter->sendout_settings = [
                ...($this->newsletter->sendout_settings ?? []),
                'lists' => $this->lists->pluck('name', 'list_id')->all(),
            ];
        }

        $this->newsletter->save();

        $subscribers->each(fn (Subscriber $s) => Mail::later($this->sendoutTime, new NewsletterMailable($this->newsletter, $s)));
    }
}
