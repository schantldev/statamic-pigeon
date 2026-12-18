<?php

namespace SchantlDev\Pigeon\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use SchantlDev\Pigeon\Mail\NewsletterPreview;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;

class SendPreviewNewsletters implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(private readonly Newsletter $newsletter, private ?Collection $subscriberEmails = null)
    {
        // ignore
    }

    public function handle(): void
    {
        if (! $this->subscriberEmails) {
            $this->subscriberEmails = Subscriber::where('active', true)->where('tester', true)->pluck('email');
        }

        $this->subscriberEmails->each(fn (string $email) => Mail::later(now(), new NewsletterPreview($this->newsletter, $email)));
    }
}
