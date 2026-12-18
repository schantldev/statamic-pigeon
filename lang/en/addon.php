<?php

return [
    'general'                               => 'Pigeon',

    'permission_view_newsletters'           => 'Show newsletters',
    'permission_create_edit_newsletter'     => 'Create/Edit newsletters',
    'permission_delete_newsletter'          => 'Delete newsletters',
    'permission_view_subscribers'           => 'Show subscribers',
    'permission_create_subscriber'          => 'Create subscriber',
    'permission_edit_subscriber'            => 'Edit subscriber',
    'permission_delete_subscriber'          => 'Delete subscriber',

    'permission_view_lists'                 => 'Show lists',
    'permission_create_edit_list'           => 'Create/Edit lists',
    'permission_delete_list'                => 'Delete lists',

    'settings_tab_general'                  => 'General',
    'settings_mail_name'                    => 'Mail from name',
    'settings_mail_from'                    => 'Mail from email',
    'settings_mail_from_desc'               => 'The sender address that is shown to subscribers when receiving a newsletter',
    'settings_return_path'                  => 'Return-Path email',
    'settings_return_path_desc'             => 'The email address that receives bounces (automated delivery failure reports).',
    'settings_default_list_id'              => 'Default Newsletter List-ID',
    'settings_default_list_id_desc'         => 'Included in the header of every newsletter, used to uniquely identify the entire newsletter list.',
    'settings_default_list_name'            => 'List name',
    'settings_default_list_name_desc'       => 'A descriptive name of the List-ID.',

    'settings_tab_double_opt_in'            => 'Double Opt-In',
    'settings_double_opt_in'                => 'Double Opt-In',
    'settings_double_opt_in_desc'           => 'Subscribers have to verify their email first before their subscription is activated.',

    'settings_tab_layout_fields'            => 'Layout',
    'settings_layout_display'               => 'Custom layout fields',
    'settings_layout_instructions'          => 'You can add custom global content to every newsletter by editing the addon\'s layout fieldset. These fields will be injected into every newsletter.',
];
