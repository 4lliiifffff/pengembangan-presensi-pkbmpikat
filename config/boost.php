<?php

declare(strict_types=1);

$isLocalEnv = env('APP_ENV', 'production') === 'local';

return [

    /*
    |--------------------------------------------------------------------------
    | Boost Master Switch
    |--------------------------------------------------------------------------
    |
    | Aktif secara default hanya pada environment local agar route /_boost/*
    | dan browser logger tidak pernah aktif di production.
    |
    */

    'enabled' => env('BOOST_ENABLED', $isLocalEnv),

    'rules' => [
        'enabled' => env('BOOST_RULES_ENABLED', $isLocalEnv),
        'scoped_guidelines' => env('BOOST_RULES_SCOPED_GUIDELINES', false),
    ],

    'guidelines' => [
        'exclude' => [],
    ],

    'skills' => [
        'exclude' => [],
    ],

    'executable_paths' => [
        'php' => env('BOOST_PHP_EXECUTABLE_PATH'),
        'composer' => env('BOOST_COMPOSER_EXECUTABLE_PATH'),
        'npm' => env('BOOST_NPM_EXECUTABLE_PATH'),
        'vendor_bin' => env('BOOST_VENDOR_BIN_EXECUTABLE_PATH'),
        'current_directory' => env('BOOST_CURRENT_DIRECTORY_EXECUTABLE_PATH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Boost Browser Logs Watcher
    |--------------------------------------------------------------------------
    |
    | Pastikan browser logs watcher (/_boost/browser-logs) hanya aktif pada
    | environment local dan otomatis nonaktif di production.
    |
    */

    'browser_logs_watcher' => env('BOOST_BROWSER_LOGS_WATCHER', $isLocalEnv),

    'browser_log_levels' => explode(',', env('BOOST_BROWSER_LOG_LEVELS', 'error,warning,info,debug')),

];
