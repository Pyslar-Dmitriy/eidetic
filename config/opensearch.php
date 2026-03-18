<?php

return [
    'host' => env('OPENSEARCH_HOST', 'https://opensearch:9200'),
    'user' => env('OPENSEARCH_USER', 'admin'),
    'password' => env('OPENSEARCH_PASSWORD', ''),
    'ssl_verify' => env('OPENSEARCH_SSL_VERIFY', false),
    'index' => env('OPENSEARCH_INDEX', 'saved_items'),
    'min_score' => env('OPENSEARCH_MIN_SCORE', 0.3),
    'min_confidence' => env('OPENSEARCH_MIN_CONFIDENCE', 0.6),
];
