<?php

namespace SchantlDev\Pigeon\Blueprints;

use Statamic\Facades\Blueprint;

class SettingsBlueprint extends Blueprint
{
    public static function make(): \Statamic\Fields\Blueprint
    {
        return Blueprint::make()->setContents([
            'tabs' => [
                __('pigeon::addon.settings_tab_general') => [
                    'sections' => [
                        'main' => [
                            'fields' => [
                                [
                                    'handle' => 'send_from_name',
                                    'field'  => [
                                        'type' => 'text',
                                        'display' => __('pigeon::addon.settings_mail_name'),
                                        'validate' => 'required|min:3',
                                    ],
                                ],
                                [
                                    'handle' => 'send_from_email',
                                    'field'  => [
                                        'type' => 'text',
                                        'display' => __('pigeon::addon.settings_mail_from'),
                                        'instructions' => __('pigeon::addon.settings_mail_from_desc'),
                                        'validate' => 'required|email|min:3',
                                    ],
                                ],
                                [
                                    'handle' => 'return_path',
                                    'field'  => [
                                        'type' => 'text',
                                        'display' => __('pigeon::addon.settings_return_path'),
                                        'instructions' => __('pigeon::addon.settings_return_path_desc'),
                                        'validate' => 'email',
                                    ],
                                ],
                            ],
                        ],
                        'newsletter_list' => [
                            'fields' => [
                                [
                                    'handle' => 'default_list_id',
                                    'field'  => [
                                        'type' => 'text',
                                        'display' => __('pigeon::addon.settings_default_list_id'),
                                        'instructions' => __('pigeon::addon.settings_default_list_id_desc'),
                                        'default' => 'newsletter',
                                        'width' => 66,
                                        'validate' => 'required|regex:/^[a-z0-9-]+$/i',
                                    ],
                                ],
                                [
                                    'handle' => 'default_list_name',
                                    'field'  => [
                                        'type' => 'text',
                                        'display' => __('pigeon::addon.settings_default_list_name'),
                                        'instructions' => __('pigeon::addon.settings_default_list_name_desc'),
                                        'width' => 33,
                                        'validate' => '',
                                    ],
                                ],
                            ],
                        ],
                        'pages' => [
                            'fields' => [
                                [
                                    'handle' => 'subscribe_page',
                                    'field'  => [
                                        'type' => 'entries',
                                        'max_items' => 1,
                                        'display' => __('pigeon::subscriber.subscribe_page'),
                                        'instructions' => __('pigeon::subscriber.subscribe_page_desc'),
                                    ],
                                ],
                                [
                                    'handle' => 'subscribe_success_page',
                                    'field'  => [
                                        'type' => 'entries',
                                        'max_items' => 1,
                                        'display' => __('pigeon::subscriber.subscribe_success_page'),
                                        'instructions' => __('pigeon::subscriber.subscribe_success_page_desc'),
                                    ],
                                ],
                                [
                                    'handle' => 'manage_page',
                                    'field'  => [
                                        'type' => 'entries',
                                        'max_items' => 1,
                                        'display' => __('pigeon::subscriber.manage_page'),
                                        'instructions' => __('pigeon::subscriber.manage_page_desc'),
                                    ],
                                ],
                                [
                                    'handle' => 'unsubscribe_success_page',
                                    'field'  => [
                                        'type' => 'entries',
                                        'max_items' => 1,
                                        'display' => __('pigeon::subscriber.unsubscribe_success_page'),
                                        'instructions' => __('pigeon::subscriber.unsubscribe_success_page_desc'),
                                    ],
                                ],
                            ]
                        ]
                    ],
                ],
                __('pigeon::addon.settings_tab_double_opt_in') => [
                    'sections' => [
                        'main' => [
                            'fields' => [
                                [
                                    'handle' => 'double_opt_in',
                                    'field'  => [
                                        'type' => 'toggle',
                                        'display' => __('pigeon::addon.settings_double_opt_in'),
                                        'instructions' => __('pigeon::addon.settings_double_opt_in_desc'),
                                    ],
                                ],
                                [
                                    'handle' => 'double_opt_in_subject',
                                    'field'  => [
                                        'type' => 'text',
                                        'display' => __('pigeon::newsletter.subject'),
                                    ],
                                ],
                                [
                                    'handle' => 'double_opt_in_content',
                                    'field' => [
                                        'full_width_setting' => true,
                                        'type' => 'group',
                                        'display' => '',
                                        'fullscreen' => false,
                                        'border' => false,
                                        'fields' => [
                                            ['import' => 'pigeon::newsletter_builder'],
                                        ],
                                    ],
                                ],
                            ],
                        ]
                    ],
                ],
                __('pigeon::addon.settings_tab_layout_fields') => [
                    'sections' => [
                        'main' => [
                            'display' => __('pigeon::addon.settings_layout_display'),
                            'instructions' => __('pigeon::addon.settings_layout_instructions'),
                            'fields' => [
                                [
                                    'handle' => 'layout',
                                    'field' => [
                                        'full_width_setting' => true,
                                        'type' => 'group',
                                        'display' => '',
                                        'fullscreen' => false,
                                        'border' => false,
                                        'fields' => [
                                            ['import' => 'pigeon::layout'],
                                        ],
                                    ],
                                ],
                            ],
                        ]
                    ],
                ],
            ],
        ]);
    }
}
