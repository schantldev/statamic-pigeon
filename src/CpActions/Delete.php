<?php

namespace SchantlDev\Pigeon\CpActions;

use Override;
use SchantlDev\Pigeon\Models\Newsletter;
use SchantlDev\Pigeon\Models\NewsletterList;
use SchantlDev\Pigeon\Models\Subscriber;

class Delete extends \Statamic\Actions\Delete
{
    #[Override]
    public function visibleTo($item)
    {
        if ($item instanceof Subscriber || $item instanceof Newsletter || $item instanceof NewsletterList) {
            return true;
        }

        return parent::visibleTo($item);
    }
}
