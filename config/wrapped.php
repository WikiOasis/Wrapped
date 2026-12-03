<?php

return [

    /*
     * Which year's Wrapped the app shows. Matches the --year passed to the
     * MediaWiki export script.
     */
    'year' => (int) env('WRAPPED_YEAR', 2026),

    /*
     * Enables /demo, which renders the Figma mock-up data without needing a
     * login or an export. Keep this off in production.
     */
    'demo' => (bool) env('WRAPPED_DEMO', false),

    /*
     * How many earlier years the lookback slide compares against. Only years
     * that have been imported count, so it is safe to leave this at 2 before
     * any past data exists: the slide just stays hidden.
     */
    'lookback' => (int) env('WRAPPED_LOOKBACK_YEARS', 2),

    /*
     * WikiOasis OAuth 2.0 (Extension:OAuth). Register a confidential client
     * on Special:OAuthConsumerRegistration/propose/oauth2 with the
     * "User identity verification only" grant, and point the callback at
     * {APP_URL}/auth/callback.
     */
    'oauth' => [
        'base_url' => rtrim(env('WIKIOASIS_OAUTH_URL', 'https://meta.wikioasis.org/w/rest.php'), '/'),
        'client_id' => env('WIKIOASIS_OAUTH_CLIENT_ID'),
        'client_secret' => env('WIKIOASIS_OAUTH_CLIENT_SECRET'),
    ],

];
