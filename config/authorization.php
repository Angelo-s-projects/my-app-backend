<?php

return [
    'login_code' => [
        'expiry_minutes' => (int) env('LOGIN_CODE_EXPIRY_MINUTES', 15),
        'max_resends' => (int) env('LOGIN_CODE_MAX_RESENDS', 3),
        'resend_cooldown_minutes' => (int) env('LOGIN_CODE_RESEND_COOLDOWN_MINUTES', 5),
        'dev_bypass_enabled' => env('LOGIN_CODE_DEV_BYPASS_ENABLED', false),
        'dev_bypass_code' => env('LOGIN_CODE_DEV_BYPASS_CODE', 12345),
    ],
];
