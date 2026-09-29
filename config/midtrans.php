<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Configuration
    |--------------------------------------------------------------------------
    |
    | Server key, client key, dan lingkungan Midtrans. Bila is_production
    | bernilai false, sandbox yang dipakai.
    |
    */

    'server_key' => env('MIDTRANS_SERVER_KEY'),

    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),

    'sanitized' => env('MIDTRANS_SANITIZED', true),

    'enable_3ds' => env('MIDTRANS_ENABLE_3DS', true),

];
