<?php

if (env('APP_ENV') === 'production'){
    return [
        'CUSTOMERIO_SITE_ID' => "7d5194cbca1a255a1ad9",
        'CUSTOMERIO_API_KEY' =>'12ba9ac7684f99b20e8c',
    ];
}else{
    return [
        'CUSTOMERIO_SITE_ID' => "7d5194cbca1a255a1ad9c",
        'CUSTOMERIO_API_KEY' =>'12ba9ac7684f99b20e8cb',
    ];
}
