@php
    $layout = config('askeva.config_ui.layout');
    $section = config('askeva.config_ui.section', 'content');
@endphp

@if($layout)
    @extends($layout)
    @section($section)
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Configuration — AskEva</title>
</head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:system-ui,-apple-system,sans-serif;color:#0f172a;">
@endif

<div style="max-width:720px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;box-shadow:0 1px 3px rgba(0,0,0,.05);">
    <h1 style="margin:0 0 6px;font-size:22px;font-weight:700;">WhatsApp (AskEva) Configuration</h1>
    <p style="margin:0 0 24px;color:#64748b;font-size:14px;">Configure your tenant WhatsApp API credentials and webhook endpoint.</p>

    @if(session('askeva_status'))
        <div style="margin-bottom:18px;padding:12px 14px;border-radius:8px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:14px;">
            {{ session('askeva_status') }}
        </div>
    @endif

    @if($errors->any())
        <div style="margin-bottom:18px;padding:12px 14px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:14px;">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="margin-bottom:24px;padding:16px;border-radius:8px;background:#f1f5f9;border:1px solid #e2e8f0;">
        <div style="font-size:13px;font-weight:600;margin-bottom:6px;color:#334155;">Your Tenant Webhook URL</div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input id="askeva-webhook-url" type="text" readonly value="{{ $webhookUrl }}"
                style="flex:1;min-width:240px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;font-size:13px;font-family:monospace;">
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('askeva-webhook-url').value)"
                style="padding:8px 14px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;cursor:pointer;font-size:13px;font-weight:500;">
                Copy URL
            </button>
        </div>
        <form method="POST" action="{{ route('askeva.settings.regenerate-key') }}" style="margin-top:10px;">
            @csrf
            <button type="submit" onclick="return confirm('Regenerating the key will invalidate the current webhook URL. Continue?')"
                style="padding:5px 10px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;color:#475569;cursor:pointer;font-size:12px;">
                Regenerate Webhook Key
            </button>
        </form>
    </div>

    <form method="POST" action="{{ route('askeva.settings.update') }}">
        @csrf

        <div style="margin-bottom:16px;">
            <label for="name" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">Account Label (Optional)</label>
            <input id="name" name="name" type="text" value="{{ old('name', $account->name) }}" placeholder="e.g. Support WhatsApp"
                style="width:100%;box-sizing:border-box;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
        </div>

        <div style="margin-bottom:16px;">
            <label for="token" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">
                AskEva API Token
                @if($account->token)
                    <span style="font-weight:400;color:#059669;">(Saved — leave blank to keep current)</span>
                @endif
            </label>
            <input id="token" name="token" type="password" autocomplete="off" placeholder="{{ $account->token ? '••••••••••••••••' : 'Paste your AskEva API token' }}"
                style="width:100%;box-sizing:border-box;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
        </div>

        <div style="margin-bottom:16px;">
            <label for="base_url" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">AskEva Base URL (Optional Override)</label>
            <input id="base_url" name="base_url" type="url" value="{{ old('base_url', $account->base_url) }}" placeholder="{{ $defaultBaseUrl }}"
                style="width:100%;box-sizing:border-box;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
            <div>
                <label for="business_phone_number_id" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">Business Phone Number ID</label>
                <input id="business_phone_number_id" name="business_phone_number_id" type="text" value="{{ old('business_phone_number_id', $account->business_phone_number_id) }}" placeholder="e.g. 123456789012345"
                    style="width:100%;box-sizing:border-box;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
            </div>
            <div>
                <label for="display_phone_number" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">Display Phone Number</label>
                <input id="display_phone_number" name="display_phone_number" type="text" value="{{ old('display_phone_number', $account->display_phone_number) }}" placeholder="e.g. +91 98765 43210"
                    style="width:100%;box-sizing:border-box;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;">
            </div>
        </div>

        <div style="margin-bottom:16px;">
            <label for="webhook_verify_token" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">Webhook Verify Token</label>
            <div style="display:flex;gap:8px;align-items:center;">
                <input id="webhook_verify_token" name="webhook_verify_token" type="text" value="{{ old('webhook_verify_token', $account->webhook_verify_token) }}"
                    style="flex:1;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;font-family:monospace;">
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('webhook_verify_token').value)"
                    style="padding:9px 14px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;cursor:pointer;font-size:13px;">
                    Copy
                </button>
            </div>
        </div>

        <div style="margin-bottom:22px;display:flex;align-items:center;gap:8px;">
            <input id="is_active" name="is_active" type="checkbox" value="1" {{ old('is_active', $account->is_active) ? 'checked' : '' }}>
            <label for="is_active" style="font-size:14px;font-weight:500;">Enable WhatsApp integration for this tenant</label>
        </div>

        <button type="submit" style="padding:10px 20px;border:none;border-radius:8px;background:#0f172a;color:#fff;font-size:14px;font-weight:600;cursor:pointer;">
            Save Configuration
        </button>
    </form>
</div>

@if($layout)
    @endsection
@else
</body>
</html>
@endif
