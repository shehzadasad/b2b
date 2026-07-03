<?php

if (env('APP_ENV') === 'production' ){
    return [
        'client_id' => "ABXOisspTaqz8JgKkdHecSkyQdvabNIP0nA9ezDHZlZM2DiZ7G",
        'client_secret' =>'g2f0sML5pNiGvHTa8TqIrJGXiwquuf5Axs67ZI6c',
        'environment' => 'production',
        'oauth_domain' => 'https://oauth.intuit.com', // Production domain
        'base_url' => 'https://quickbooks.api.intuit.com', // Production domain
        'oauth_redirect_uri' => "https://b2b.harvv.com/integration/quickbook/invoice",
    ];
}
else{
    return [
        'client_id' => "ABJgkmCtSFQPoQIXvSj0FvsPm2xBrKb7FFhpKVAEAyi3ksrBeM",
        'client_secret' =>'TtHgGCmbqyqhlQrPhU5cYX4XisUufBTnxKvziTWY',
        'environment' => 'sandbox',
        'oauth_domain' => 'https://oauth.intuit.com', // Production domain
        'base_url' => 'https://sandbox-quickbooks.api.intuit.com/', // Production domain
        'oauth_redirect_uri' => "http://localhost:8000/integration/quickbook/invoice",
    ];
}