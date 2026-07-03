<?php

return [
    'stripe_key' => env('APP_ENV') === 'production' ? env('STRIPE_SECRET') : env('STRIPE_SECRET_TEST_KEY')
    // Add other configuration options as needed
];