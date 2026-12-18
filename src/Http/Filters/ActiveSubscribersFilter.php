<?php

namespace SchantlDev\Pigeon\Http\Filters;

use Statamic\Query\Scopes\Filter;

class ActiveSubscribersFilter extends Filter
{
    public static function title()
    {
        return __('pigeon::subscriber.active');
    }

    public function fieldItems()
    {
        return [
            'active' => [
                'type' => 'button_group',
                'options' => [
                    'false' => __('No'),
                    'true' => __('Yes'),
                ],
            ],
        ];
    }

    public function apply($query, $values)
    {
        return $query->where('active', filter_var($values['active'], FILTER_VALIDATE_BOOLEAN));
    }

    public function visibleTo($key)
    {
        return $key === 'subscribers';
    }
}
