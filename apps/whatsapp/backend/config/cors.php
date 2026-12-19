<?php
// config/cors.php
return [
    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'login',
        'logout',
        'register',
        'user',
        'forgot-password',
        'reset-password',
        'email/*',
        // or simply: '*'  (safe if you trust your allowed_origins list)
    ],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:5173',
        'https://localhost:5173',
        'http://127.0.0.1:5173',
        'https://127.0.0.1:5173',
        'http://localhost:4173',
        'https://localhost:4173',
        'http://127.0.0.1:4173',
        'https://127.0.0.1:4173',
        'http://localhost:3010',
        'http://127.0.0.1:3010',
        'https://chat.800pharmacy.ae',
        'https://wa.800pharmacy.ae',
        'https://storage.800pharmacy.ae',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];


/*
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:5173',
        'https://localhost:5173',
        'http://127.0.0.1:5173',
    	'https://127.0.0.1:5173',
    
        'http://localhost:4173',
        'https://localhost:4173',
        'http://127.0.0.1:4173',
    	'https://127.0.0.1:4173',

	    'https://chat.800pharmacy.ae',
        'https://wa.800pharmacy.ae',
    	'https://storage.800pharmacy.ae',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true, // needed for Sanctum cookie auth
];
*/
