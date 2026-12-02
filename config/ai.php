<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider
    |--------------------------------------------------------------------------
    |
    | The provider used when an agent does not name one. Claudio only talks to
    | Gemini, with a second Gemini entry as a fallback (see below).
    |
    */

    'default' => 'gemini',

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | Embeddings are not used yet, so nothing is cached. If they are added,
    | point these at the cache store the application already uses.
    |
    */

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
            'individually' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Providers
    |--------------------------------------------------------------------------
    |
    | Each entry is a provider plus an API key. Only "gemini" and
    | "gemini-backup" are needed; the backup catches requests when Gemini is
    | unavailable. It reuses GEMINI_API_KEY unless a separate key is set.
    |
    */

    'providers' => [
        'gemini' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/'),
            'models' => [
                'text' => [
                    // Fast answers (the default mode).
                    'default' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
                    // Smart answers. Must differ from the default, or Smart and
                    // Fast are the same thing; a test protects this.
                    'smartest' => env('GEMINI_SMARTEST_MODEL', 'gemini-3.8-flash'),
                ],
            ],
        ],

        'gemini-backup' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_BACKUP_API_KEY', env('GEMINI_API_KEY')),
            'url' => env('GEMINI_BACKUP_URL', env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/')),
            'models' => [
                'text' => [
                    'default' => env('GEMINI_BACKUP_MODEL', 'gemini-3.1-flash-lite'),
                ],
            ],
        ],
    ],

];
