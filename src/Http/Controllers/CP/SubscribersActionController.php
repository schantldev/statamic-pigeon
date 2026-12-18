<?php

namespace SchantlDev\Pigeon\Http\Controllers\CP;

use SchantlDev\Pigeon\Models\Subscriber;
use Statamic\Http\Controllers\CP\ActionController;

class SubscribersActionController extends ActionController
{
    protected static string $key = 'subscribers';

    protected function getSelectedItems($items, $context)
    {
        return $items->map(function ($item) {
            return Subscriber::find($item);
        });
    }
}
