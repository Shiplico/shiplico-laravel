<?php

return [

    // The key of the shop. Keep it on your server.
    'key' => env('SHIPLICO_KEY'),

    // The language of the problems of an order: "en" or "fr".
    'locale' => env('SHIPLICO_LOCALE'),

    // The number of new attempts after a failure.
    'max_retries' => 2,

    'webhook' => [

        // The secret that Shiplico gives with the address. Without it, every message is refused.
        'secret' => env('SHIPLICO_WEBHOOK_SECRET'),

        // The path that receives the messages. Use null to remove the route.
        'path' => 'shiplico/webhook',

        // The cache store that remembers the messages and the delivery modes, or null for the default one.
        'store' => null,

    ],

];
