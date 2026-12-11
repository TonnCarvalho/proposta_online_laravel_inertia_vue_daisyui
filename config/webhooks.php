<?php

return [
    'clicksign' => [
        'secret'    => env('CLICKSIGN_WEBHOOK_SECRET'),
        'header'    => 'Content-Hmac',
        'prefixo'   => 'sha256=',
        'algoritmo' => 'sha256',
    ]
];
