<?php

namespace SchantlDev\Pigeon\Blueprints;

use Statamic\Facades\Blueprint;

class SubscriberBlueprint extends Blueprint
{
    public static function make(): \Statamic\Fields\Blueprint
    {
        return Blueprint::make()->setContents([
            'sections' => [
                'main' => [
                    'fields' => [
                        [
                            'handle' => 'email',
                            'field' => [
                                'type' => 'text',
                                'width' => '50',
                                'display' => __('pigeon::subscriber.email'),
                                'validate' => 'required|email|min:3',
                                'listable' => true,
                            ],
                        ],
                        [
                            'handle' => 'site_handle',
                            'field' => [
                                'type' => 'sites',
                                'mode' => 'select',
                                'max_items' => 1,
                                'width' => '50',
                                'display' => __('pigeon::subscriber.site_handle'),
                                'validate' => 'required',
                                'listable' => false,
                            ],
                        ],
                    ],
                ],
                'sidebar' => [
                    'fields' => [
                        [
                            'handle' => 'active',
                            'field' => [
                                'type' => 'toggle',
                                'display' => __('pigeon::subscriber.active'),
                                'listable' => true,
                            ],
                        ],
                        [
                            'handle' => 'tester',
                            'field' => [
                                'type' => 'toggle',
                                'display' => __('pigeon::subscriber.tester'),
                                'listable' => true,
                            ],
                        ],
                        [
                            'handle' => 'newsletter_lists',
                            'field' => [
                                'type' => 'newsletter_lists',
                                'display' => __('pigeon::list.model_name_plural'),
                                'listable' => true,
                            ],
                        ],
                        [
                            'handle' => 'created_at',
                            'field' => [
                                'type' => 'date',
                                'visibility' => 'read_only',
                                'display' => __('pigeon::subscriber.subscribed_since'),
                                'listable' => 'hidden',
                            ],
                        ],
                        [
                            'handle' => 'deleted_at',
                            'field' => [
                                'type' => 'date',
                                'visibility' => 'read_only',
                                'display' => __('pigeon::subscriber.unsubscribed_at'),
                                'listable' => 'hidden',
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }
}
