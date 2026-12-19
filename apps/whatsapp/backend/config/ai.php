<?php

return [
    'default_provider' => env('AI_PROVIDER_DEFAULT', 'internal'),
    'internal_endpoint' => env('AI_INTERNAL_ENDPOINT', ''),
    'request_timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 20),
    'max_retries' => (int) env('AI_MAX_RETRIES', 1),
];
