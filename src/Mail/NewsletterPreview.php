<?php

namespace SchantlDev\Pigeon\Mail;

use Illuminate\Mail\Mailables\Headers;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\Subscriber;

class NewsletterPreview extends NewsletterMailable
{
    public string $newsletterType = 'newsletter_preview';

    public ?Subscriber $subscriber = null;

    public function __construct(public readonly Newsletter $newsletter, private readonly string $sendToEmail, bool $resolveSubscriber = true)
    {
        parent::__construct();

        $this->fillNewsletterData($this->newsletter->newsletter_builder);

        if ($resolveSubscriber) {
            $this->subscriber = Subscriber::findActive($this->sendToEmail)->first();
            if ($this->subscriber && $this->newsletterType = 'newsletter') {
                $this->initSubscriptionLinks($this->subscriber);
            }
        }
    }

    public function headers(): Headers
    {
        $listId = ['List-Id' => ''];

        if (! $this->subscriber) {
            return new Headers(text: $listId);
        }

        return new Headers(
            text: [
                ...$listId,
                'List-Unsubscribe' => "<{$this->subscriber->cancelSubscriptionOneClickLink()}>",
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        );
    }

    public function build(): static
    {
        return $this->view('pigeon::newsletter')
            ->subject($this->newsletter->subject)
            ->to($this->sendToEmail);
    }
}
