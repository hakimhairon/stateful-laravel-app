<?php

// STATEFUL: Using file-based cache - not shared across instances
return [
    'default' => 'file',
    'stores' => [
        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
        ],
    ],
    'prefix' => 'stateful_app',
];
