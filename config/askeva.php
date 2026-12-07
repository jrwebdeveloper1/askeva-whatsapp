<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AskEva API Base URL
    |--------------------------------------------------------------------------
    |
    | Here you may specify the base URL for the AskEva WhatsApp API.
    |
    */
    'base_url' => env('ASKEVA_BASE_URL', 'https://backend.askeva.io/v1/message/send-message'),

    /*
    |--------------------------------------------------------------------------
    | AskEva API Token
    |--------------------------------------------------------------------------
    |
    | Your unique AskEva authentication token.
    |
    */
    'token' => env('ASKEVA_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | AskEva Webhook Verify Token
    |--------------------------------------------------------------------------
    |
    | Your custom verification token used to verify the webhook challenge.
    |
    */
    'webhook_verify_token' => env('ASKEVA_WEBHOOK_VERIFY_TOKEN', env('ASKEVA_TOKEN')),

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenancy Configuration
    |--------------------------------------------------------------------------
    |
    | Enable SaaS multi-tenancy support. When disabled (default), the package
    | uses the single-tenant .env credentials above with zero breaking changes.
    |
    */
    'multi_tenancy' => [
        'enabled' => env('ASKEVA_MULTI_TENANCY', false),

        // Supported column types: 'bigint', 'uuid', 'string'
        'tenant_id_type' => env('ASKEVA_TENANT_ID_TYPE', 'bigint'),

        // Column name used in package tables
        'tenant_column' => 'tenant_id',

        // Class implementing Askeva\WhatsApp\Contracts\TenantResolverInterface
        // or a callable/null to resolve the current tenant ID automatically.
        'resolver' => null,

        // Model class for storing per-tenant AskEva credentials
        'account_model' => \Askeva\WhatsApp\Models\AskevaAccount::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Routing Configuration
    |--------------------------------------------------------------------------
    |
    | Configure route prefix and middleware for incoming WhatsApp webhooks.
    |
    */
    'webhooks' => [
        'prefix' => 'askeva',
        'middleware' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tenant Configuration UI
    |--------------------------------------------------------------------------
    |
    | Enable a built-in settings page where each tenant can configure their
    | WhatsApp / AskEva credentials and copy their tenant-specific webhook URL.
    |
    */
    'config_ui' => [
        'enabled' => env('ASKEVA_CONFIG_UI', false),
        'prefix' => 'askeva/settings',
        'middleware' => ['web', 'auth'],
        // Optional Blade layout to extend (e.g., 'layouts.app'). Null renders standalone.
        'layout' => null,
        'section' => 'content',
    ],
];
