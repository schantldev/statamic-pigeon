<?php

namespace SchantlDev\Pigeon\Actions;

use SchantlDev\Pigeon\Models\Subscriber;

class UpdateSubscriber
{
    public function __invoke(Subscriber $subscriber, array $data, ?array $newsletterLists): void
    {
        $subscriber->update($data);

        if ($newsletterLists) {
            $subscriber->lists()->sync($newsletterLists);
        }
    }
}
