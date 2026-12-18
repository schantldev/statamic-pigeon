<?php

namespace SchantlDev\Pigeon\Mail;

use Illuminate\Mail\Mailables\Headers;
use SchantlDev\Pigeon\Models\Newsletter as NewsletterModel;
use SchantlDev\Pigeon\Models\Subscriber;
use Statamic\Support\Str;

class Newsletter extends NewsletterMailable
{
    public function __construct(public readonly NewsletterModel $newsletter, public readonly Subscriber $subscriber)
    {
        parent::__construct();

        $this->fillNewsletterData($this->newsletter->newsletter_builder);
        $this->initSubscriptionLinks($this->subscriber);
        $this->initTracking($this->newsletter);
    }

    public function headers(): Headers
    {
        $text = [
            'List-Unsubscribe' => "<{$this->subscriber->cancelSubscriptionOneClickLink()}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ];

        if ($listId = $this->listIdHeader()) {
            $text['List-Id'] = $listId;
        }

        return new Headers(text: $text);
    }

    /**
     * The List-Id header according to RFC 2919
     */
    protected function listIdHeader(): ?string
    {
        $domain = Str::after($this->fromEmail ?? '', '@') ?: 'localhost';
        $listId = Str::slug($this->listId) ?: 'newsletter';

        $value = "{$listId}.{$domain}";

        if ($this->listName) {
            $listName = $this->listName;

            // A phrase containing special characters must be a quoted string.
            if (Str::of($listName)->match('/[()<>@,;:".\[\]\x00-\x1F\x7F]/')->isNotEmpty()) {
                $listName = '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $listName).'"';
            }

            return "{$listName} <{$value}>";
        }

        return "<{$value}>";
    }

    public function build(): static
    {
        return $this->view('pigeon::newsletter')
            ->subject($this->newsletter->subject)
            ->to($this->subscriber->email);
    }
}
