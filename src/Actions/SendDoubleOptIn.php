<?php

namespace SchantlDev\Pigeon\Actions;

use Illuminate\Support\Facades\Mail;
use SchantlDev\Pigeon\Mail\DoubleOptIn;
use SchantlDev\Pigeon\Models\Subscriber;

class SendDoubleOptIn
{
    public function __invoke(Subscriber $subscriber): void
    {
        Mail::send(new DoubleOptIn($subscriber));
    }
}
