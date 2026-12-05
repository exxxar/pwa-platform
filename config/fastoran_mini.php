<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fastoran Mini fixed tenant
    |--------------------------------------------------------------------------
    | Set FASTORAN_MINI_TENANT_ID in .env. The mobile client never chooses
    | a tenant and must not be allowed to override this value per request.
    */
    'tenant_id' => env('FASTORAN_MINI_TENANT_ID'),
    'token_name' => env('FASTORAN_MINI_TOKEN_NAME', 'fastoran-mini'),
    'token_expiration_days' => (int) env('FASTORAN_MINI_TOKEN_EXPIRATION_DAYS', 365),
];
