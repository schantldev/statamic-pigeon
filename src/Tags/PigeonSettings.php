<?php

namespace SchantlDev\Pigeon\Tags;

use Illuminate\Support\Collection;
use SchantlDev\Pigeon\Blueprints\SettingsBlueprint;
use SchantlDev\Pigeon\Pigeon;
use Statamic\Contracts\Data\Augmentable;
use Statamic\Fields\Value;
use Statamic\Tags\Tags;

class PigeonSettings extends Tags
{
    private Collection $settings;

    public function __construct()
    {
        $settingsBlueprint = SettingsBlueprint::make();
        $this->settings = $settingsBlueprint->fields()->addValues(Pigeon::settings()->raw())->augment()->values();
    }

    public function wildcard($tag)
    {
        $value = $this->settings->get($tag);

        if ($value instanceof Value) {
            $value = $value->value();
        }

        if ($value instanceof Augmentable) {
            $value = $value->toAugmentedArray();
        }

        return [$value];
    }
}
