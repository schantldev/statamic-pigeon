<?php

return [
    'sendout' => [
        // Subscribers are processed in chunks of this size, each running as its own queued job within the batch.
        'chunk_size' => 250,
    ],

    'theme' => [
        'primaryColor' => '#0084d1',
        'primaryComplementaryColor' => '#0069a8',

        'backgroundColor' => '#f0f9ff',
        'bodyColor' => '#343c46',
        'bodyColorDark' => '#000000',
        'footerColor' => '#6b7280',
        'footerColorDark' => '#030712',

        'linkColor' => '#0069a8',
        'separatorColor' => '#0084d1',

        'buttonBorderRadius' => '8px',
        'tableBorderRadius' => '8px',
    ],
];
