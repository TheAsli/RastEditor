<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WordPress / RastEditor backend
    |--------------------------------------------------------------------------
    |
    | Public URL of the WordPress installation that runs the RastEditor
    | plugins. Use HTTPS in production and keep the editor on the same
    | registrable domain so the editor iframe can share login cookies.
    |
    */
    'base_url' => env('RASTEDITOR_URL', 'https://editor.example.com'),

    /*
    |--------------------------------------------------------------------------
    | Shared secret
    |--------------------------------------------------------------------------
    |
    | Must match RASTEDITOR_BRIDGE_SECRET in the WordPress wp-config.php.
    | Generate one with: openssl rand -hex 32
    |
    */
    'secret' => env('RASTEDITOR_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Prefix and middleware applied to the bridge routes. Add "auth" (or a
    | policy/gate middleware) so only your own users can open the editor and
    | read page content.
    |
    */
    'route_prefix' => env('RASTEDITOR_ROUTE_PREFIX', 'rasteditor'),

    'middleware' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('RASTEDITOR_MIDDLEWARE', 'web'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | HTTP and cache
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('RASTEDITOR_TIMEOUT', 15),

    'cache_ttl' => (int) env('RASTEDITOR_CACHE_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Editor panel
    |--------------------------------------------------------------------------
    */
    'panel_title' => env('RASTEDITOR_PANEL_TITLE', 'RastEditor'),

    /*
    |--------------------------------------------------------------------------
    | Embed UI locale
    |--------------------------------------------------------------------------
    |
    | Locale used for the editor toolbar and status messages. Null falls back
    | to the Laravel application locale. Persian (`fa`) renders RTL.
    |
    */
    'locale' => env('RASTEDITOR_LOCALE'),

    'iframe_height' => env('RASTEDITOR_IFRAME_HEIGHT', 'calc(100vh - 64px)'),

    'return_url' => env('RASTEDITOR_RETURN_URL'),
];
