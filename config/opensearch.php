<?php

return [
    'host' => env('OPENSEARCH_HOST', 'https://opensearch:9200'),
    'user' => env('OPENSEARCH_USER', 'admin'),
    'password' => env('OPENSEARCH_PASSWORD'),
    'ssl_verify' => env('OPENSEARCH_SSL_VERIFY', false),
    'index' => env('OPENSEARCH_INDEX', 'saved_items'),
];
