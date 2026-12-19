<?php

return [
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'ollama'),
    'ollama' => [
        'base_url' => env('OLLAMA_BASE_URL', 'http://host.docker.internal:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5-coder:7b'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 60),
    ],
];
