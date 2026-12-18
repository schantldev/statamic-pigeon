<?php

namespace SchantlDev\Pigeon\CpActions;

use Override;
use SchantlDev\Pigeon\Models\Newsletter;
use Statamic\Actions\Action;

use function Statamic\trans as __;

class Duplicate extends Action
{
    protected $icon = 'duplicate';

    public static function title()
    {
        return __('Duplicate');
    }

    #[Override]
    public function visibleTo($item)
    {
        if ($item instanceof Newsletter) {
            return true;
        }

        return false;
    }

    #[Override]
    public function authorize($user, $item)
    {
        return $user->can('create', $item);
    }

    #[Override]
    public function authorizeBulk($user, $items)
    {
        return false;
    }

    #[Override]
    public function run($items, $values)
    {
        $items->each(function (Newsletter $newsletter) {
            $duplicate = $newsletter->replicate([
                'sendout_count',
                'batch_id',
                'created_at',
                'updated_at',
                'sent_at',
                'deleted_at',
            ]);

            $duplicate->sendout_settings = [
                'utm_source' => isset($newsletter->sendout_settings['utm_source'])
                        ? $newsletter->sendout_settings['utm_source']
                        : null,
            ];

            $duplicate->save();
        });
    }
}
