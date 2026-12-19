<?php
return ['public_url' => env('RENTAL_PUBLIC_URL', 'http://localhost:3200'), 'social_live' => (bool) env('MAESTRO_SOCIAL_LIVE', false), 'secure_otp' => (bool) env('MAESTRO_SECURE_OTP', false), 'hold_minutes' => max(1, (int) env('MAESTRO_HOLD_MINUTES', 60))];
