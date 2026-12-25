<?php

use App\Enums\TenantIdentification;

$centralDomain = env('PRODUCT_CENTRAL_DOMAIN');

if (! is_string($centralDomain) || $centralDomain === '') {
    $centralDomain = parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
}

return [

    /*
    |--------------------------------------------------------------------------
    | Product Identity
    |--------------------------------------------------------------------------
    |
    | Each SaaS built from this foundation should set its own product name.
    | The vendor remains Diligent Creators (Private) Limited.
    |
    */

    'name' => env('PRODUCT_NAME', env('APP_NAME', 'DC SaaS Foundation')),

    'vendor' => 'Diligent Creators (Private) Limited',

    /*
    |--------------------------------------------------------------------------
    | Tenant Identification
    |--------------------------------------------------------------------------
    |
    | Path URLs stay available in every mode. Subdomain and custom host
    | resolution can be enabled per product without changing the route files.
    |
    | Supported: path, path_prefixed, subdomain, custom
    |
    */

    'identification' => env('PRODUCT_TENANT_IDENTIFICATION', TenantIdentification::Path->value),

    'central_domain' => $centralDomain,

    'central_prefix' => 'platform',

    'previous_central_prefixes' => [],

    'billing_mode' => 'per_workspace',

    'workspace_price_minor' => 0,

    'module_prices' => [],

    'billing_currency' => 'usd',

    /*
    |--------------------------------------------------------------------------
    | Module Flags
    |--------------------------------------------------------------------------
    |
    | Existing foundation modules default to enabled so current products keep
    | working. Optional integrations default to disabled until a product turns
    | them on.
    |
    */

    'modules' => [
        'billing' => filter_var(env('PRODUCT_MODULE_BILLING', true), FILTER_VALIDATE_BOOLEAN),
        'branches' => filter_var(env('PRODUCT_MODULE_BRANCHES', true), FILTER_VALIDATE_BOOLEAN),
        'files' => filter_var(env('PRODUCT_MODULE_FILES', true), FILTER_VALIDATE_BOOLEAN),
        'notifications' => filter_var(env('PRODUCT_MODULE_NOTIFICATIONS', true), FILTER_VALIDATE_BOOLEAN),
        'audit' => filter_var(env('PRODUCT_MODULE_AUDIT', true), FILTER_VALIDATE_BOOLEAN),
        'api' => filter_var(env('PRODUCT_MODULE_API', true), FILTER_VALIDATE_BOOLEAN),
        'platform' => filter_var(env('PRODUCT_MODULE_PLATFORM', true), FILTER_VALIDATE_BOOLEAN),
        'domains' => filter_var(env('PRODUCT_MODULE_DOMAINS', false), FILTER_VALIDATE_BOOLEAN),
        'socialite' => filter_var(env('PRODUCT_MODULE_SOCIALITE', false), FILTER_VALIDATE_BOOLEAN),
        'sms' => filter_var(env('PRODUCT_MODULE_SMS', false), FILTER_VALIDATE_BOOLEAN),
        'support' => filter_var(env('PRODUCT_MODULE_SUPPORT', false), FILTER_VALIDATE_BOOLEAN),
        'realtime' => filter_var(env('PRODUCT_MODULE_REALTIME', false), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Domain Verification
    |--------------------------------------------------------------------------
    */

    'domains' => [
        'verification_prefix' => env('PRODUCT_DOMAIN_VERIFICATION_PREFIX', '_dc-foundation'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Support
    |--------------------------------------------------------------------------
    */

    'support' => [
        'address' => env('SUPPORT_MAIL_ADDRESS'),
    ],

];
