# Askeva WhatsApp Laravel Package

A Laravel package to seamlessly integrate with the AskEva WhatsApp API. This package provides a fluent API client to send various types of WhatsApp messages (Text, Image, Video, Document, Carousel, Authentication) and a built-in webhook receiver to automatically handle and store incoming WhatsApp webhooks.

## Installation

You can install the package via composer (assuming it is published to Packagist or a custom repository):

```bash
composer require jrwebdeveloper1/askeva-whatsapp
```

### Publish the Configuration

Publish the package configuration file to your application's `config` directory:

```bash
php artisan vendor:publish --tag=askeva-config
```

This will create a `config/askeva.php` file where you can define your API base URL, Token, and Webhook Verify Token.

### Run Migrations

This package includes a database migration to store incoming webhooks. Run the migrations to create the `askeva_webhooks` table:

```bash
php artisan migrate
```

## Configuration

Add the necessary environment variables to your `.env` file:

```env
# Your AskEva API Token (Required)
ASKEVA_TOKEN=your_askeva_api_token

# Your AskEva API Base URL (Optional, defaults to the production endpoint)
ASKEVA_BASE_URL=https://backend.askeva.io/v1/message/send-message

# Your custom webhook verify token (Optional, defaults to ASKEVA_TOKEN if not set)
ASKEVA_WEBHOOK_VERIFY_TOKEN=your_custom_webhook_verify_token
```

## Webhooks

The package automatically registers the following routes to handle WhatsApp webhooks:

- `GET /askeva/webhook` - Used by the Meta/WhatsApp dashboard to verify your webhook URL.
- `POST /askeva/webhook` - Used to receive actual webhook events (messages, status updates).

When configuring your webhook URL in the WhatsApp/Meta dashboard, point it to:
`https://your-domain.com/askeva/webhook`

Incoming payloads are automatically saved to the `askeva_webhooks` database table. You can retrieve them using the provided Eloquent Model:

```php
use Askeva\WhatsApp\Models\AskevaWebhook;

$webhooks = AskevaWebhook::latest()->get();
```

## Usage

You can use the `AskEva` Facade to easily send messages. 

### 1. Send a Text Template
```php
use Askeva\WhatsApp\Facades\AskEva;

AskEva::sendTextTemplate('919876543210', 'hello_world_template', 'en');
```

### 2. Send a Text Template with Variables
```php
AskEva::sendTextWithVariables('919876543210', 'welcome_template', ['John Doe', 'Monday'], 'en');
```

### 3. Send an Image Template with Variables
```php
AskEva::sendImageWithVariables(
    '919876543210', 
    'monthly_report_template', 
    'https://example.com/report-image.jpg', 
    ['John'], 
    'en'
);
```

### 4. Send a Video Template with Variables
```php
AskEva::sendVideoWithVariables(
    '919876543210', 
    'promo_video_template', 
    'https://example.com/promo.mp4', 
    ['50% Discount'], 
    'en'
);
```

### 5. Send a Document Template with Variables
```php
AskEva::sendDocumentWithVariables(
    '919876543210', 
    'invoice_template', 
    'https://example.com/invoice_123.pdf', 
    'Invoice_123.pdf', 
    ['John Doe', '$150.00'], 
    'en'
);
```

### 6. Send an Authentication/OTP Template
```php
AskEva::sendAuthenticationTemplate('919876543210', 'auth_otp_template', '123456', 'en');
```

## SaaS / Multi-Tenant Usage

Multi-tenancy is **opt-in** and disabled by default (`multi_tenancy.enabled = false`), so existing single-tenant installations are completely unaffected.

### 1. Enable Multi-Tenancy & Configure `tenant_id` Type

In `.env` or `config/askeva.php`:

```env
ASKEVA_MULTI_TENANCY=true
# Supported types: bigint, uuid, string
ASKEVA_TENANT_ID_TYPE=bigint
ASKEVA_CONFIG_UI=true
```

Run `php artisan migrate` to create `askeva_accounts` and add the nullable `tenant_id` column to `askeva_webhooks`.

### 2. Configure Tenant Resolution

Register a `TenantResolverInterface` implementation (or closure) in `config/askeva.php`:

```php
'multi_tenancy' => [
    'enabled' => true,
    'tenant_id_type' => 'bigint', // 'bigint', 'uuid', or 'string'
    'resolver' => \App\Services\AskevaTenantResolver::class,
],
```

```php
namespace App\Services;

use Askeva\WhatsApp\Contracts\TenantResolverInterface;

class AskevaTenantResolver implements TenantResolverInterface
{
    public function resolve(): int|string|null
    {
        return auth()->user()?->tenant_id;
    }
}
```

### 3. Sending Messages for a Tenant

You can either use the **exact same Facade calls** (auto-resolved via `TenantResolverInterface`) or scope explicitly:

```php
// Auto-resolved from the active tenant
AskEva::sendTextTemplate('919876543210', 'hello_world_template', 'en');

// Explicit tenant ID (safe for queues & Laravel Octane)
AskEva::forTenant($tenantId)->sendTextTemplate('919876543210', 'hello_world_template', 'en');

// Direct credentials
AskEva::withCredentials($token, $baseUrl, $tenantId)->sendTextTemplate('919876543210', 'hello_world_template', 'en');
```

### 4. Tenant WhatsApp Configuration Page

When `ASKEVA_CONFIG_UI=true`, tenants can visit `/askeva/settings` (configurable via `config_ui.prefix` and `config_ui.middleware`) to:
- Copy their unique tenant webhook URL: `https://your-domain.com/askeva/webhook/{tenantKey}`
- Copy/set their **Webhook Verify Token**
- Save their **AskEva API Token** (encrypted at rest), **Business Phone Number ID**, and **Display Phone Number**

To customize the view, publish it:

```bash
php artisan vendor:publish --tag=askeva-views
```

### 5. Per-Tenant Webhooks & Events

- **Per-Tenant URL**: `GET/POST /askeva/webhook/{tenantKey}` verifies using the tenant's `webhook_verify_token` and stores `AskevaWebhook` tagged with `tenant_id`.
- **Events**: Listen to `AskevaMessageSent`, `AskevaMessageFailed`, and `AskevaWebhookReceived` for usage metering, billing, or real-time inbox updates.

## License
The MIT License (MIT). Please see License File for more information.
