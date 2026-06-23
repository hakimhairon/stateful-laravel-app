<?php

// STATEFUL: All file storage on local disk - not accessible across containers
return [
    'default' => 'local',
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
        ],
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => '/storage',
            'visibility' => 'public',
        ],
        'uploads' => [
            'driver' => 'local',
            'root' => public_path('uploads'),
        ],
    ],
];
