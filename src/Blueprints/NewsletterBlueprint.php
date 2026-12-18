<?php

namespace SchantlDev\Pigeon\Blueprints;

use Statamic\Facades\Blueprint;

class NewsletterBlueprint extends Blueprint
{
    public static function make(): \Statamic\Fields\Blueprint
    {
        return Blueprint::make()->setContents([
            'tabs' => [
                __('pigeon::newsletter.general') => [
                    'sections' => [
                        'main' => [
                            'fields' => [
                                [
                                    'import' => 'pigeon::newsletter_builder',
                                ],
                            ],
                        ],
                    ],
                ],
                __('pigeon::newsletter.sendout_settings') => [
                    'sections' => [
                        'main' => [
                            'fields' => [
                                [
                                    'handle' => 'subject',
                                    'field' => [
                                        'type' => 'text',
                                        'width' => '100',
                                        'display' => __('pigeon::newsletter.subject'),
                                        'validate' => 'required',
                                        'listable' => true,
                                    ],
                                ],
                                [
                                    'handle' => 'sendout_settings',
                                    'field' => [
                                        'type' => 'group',
                                        'border' => false,
                                        'fullscreen' => false,
                                        'fields' => [
                                            [
                                                'handle' => 'utm_source',
                                                'field' => [
                                                    'type' => 'text',
                                                    'width' => '33',
                                                    'default' => 'newsletter',
                                                    'display' => __('pigeon::newsletter.utm_source'),
                                                    'instructions' => __('pigeon::newsletter.utm_source_instructions'),
                                                    'instructions_position' => 'below',
                                                    'validate' => 'required',
                                                    'listable' => false,
                                                ],
                                            ],
                                            [
                                                'handle' => 'utm_campaign',
                                                'field' => [
                                                    'type' => 'utm_campaign_slug',
                                                    'from' => 'subject',
                                                    'width' => '33',
                                                    'display' => __('pigeon::newsletter.utm_campaign'),
                                                    'instructions' => __('pigeon::newsletter.utm_campaign_instructions'),
                                                    'instructions_position' => 'below',
                                                    'validate' => '',
                                                    'listable' => false,
                                                ],
                                            ],
                                            [
                                                'handle' => 'use_tracking_links',
                                                'field' => [
                                                    'type' => 'toggle',
                                                    'width' => '33',
                                                    'display' => __('pigeon::newsletter.use_tracking_links'),
                                                    'instructions' => __('pigeon::newsletter.use_tracking_links_instructions'),
                                                    'instructions_position' => 'below',
                                                    'default' => true,
                                                    'listable' => false,
                                                ],
                                            ],
                                            [
                                                // Set when the newsletter is sent out. A hidden sub-field is
                                                // needed so the group fieldtype doesn't drop it on save.
                                                'handle' => 'lists',
                                                'field' => [
                                                    'type' => 'hidden',
                                                    'listable' => false,
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                                [
                                    'handle' => 'sent_at',
                                    'field' => [
                                        'type' => 'hidden',
                                        'width' => '100',
                                        'display' => __('pigeon::newsletter.sent'),
                                        'time_enabled' => true,
                                        'listable' => true,
                                    ],
                                ],
                                [
                                    'handle' => 'sendout_count',
                                    'field' => [
                                        'type' => 'hidden',
                                        'width' => '100',
                                        'display' => __('pigeon::newsletter.sendout_count'),
                                        'listable' => true,
                                    ],
                                ],
                                [
                                    'handle' => 'send_utility',
                                    'field' => [
                                        'type' => 'send_utility',
                                        'width' => '100',
                                        'display' => __('pigeon::newsletter.send_utility'),
                                        'listable' => false,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }
}
