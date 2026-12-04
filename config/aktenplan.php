<?php

/*
 |--------------------------------------------------------------------------
 | Aktenplan configuration
 |--------------------------------------------------------------------------
 |
 | Metadata describing the source of the official data and limits for the
 | public, read-only search endpoints. All machine-readable representations
 | (HTML, Markdown, JSON, llms.txt) are generated from the same database.
 |
 */

return [

    'source' => env('AKTENPLAN_SOURCE', 'Aktenplan 2022 der Evangelischen Landeskirche in Württemberg'),

    'publisher' => env('AKTENPLAN_PUBLISHER', 'Evangelische Landeskirche in Württemberg'),

    'version' => env('AKTENPLAN_VERSION', '2022'),

    'description' => env(
        'AKTENPLAN_DESCRIPTION',
        'Hierarchischer Aktenplan zur Schriftgutverwaltung in der Evangelischen Landeskirche in Württemberg.'
    ),

    'search' => [
        'default_limit' => 20,
        'max_limit' => 100,
        'max_query_length' => 200,
    ],

    /*
     * Generous per-IP limits: high enough for legitimate crawlers, low enough
     * to stop abusive repeated export requests (issue #1, sections 2.4 and 7).
     */
    'rate_limits' => [
        'public_per_minute' => 120,
        'heavy_per_minute' => 60,
    ],
];
