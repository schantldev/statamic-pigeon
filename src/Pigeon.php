<?php

namespace SchantlDev\Pigeon;

use Statamic\Contracts\Addons\Settings;
use Statamic\Facades\Addon;

class Pigeon
{
    const string PACKAGE = 'schantldev/statamic-pigeon';

    public static function settings(): Settings
    {
        return Addon::get(static::PACKAGE)->settings();
    }
}
