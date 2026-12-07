<?php

namespace Askeva\WhatsApp\Models;

use Askeva\WhatsApp\Contracts\AskevaTenantAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class AskevaAccount extends Model implements AskevaTenantAccount
{
    use SoftDeletes;

    protected $table = 'askeva_accounts';

    protected $fillable = [
        'tenant_id',
        'name',
        'business_phone_number_id',
        'display_phone_number',
        'token',
        'base_url',
        'webhook_key',
        'webhook_verify_token',
        'is_active',
    ];

    protected $hidden = [
        'token',
        'webhook_verify_token',
    ];

    protected $casts = [
        'token' => 'encrypted',
        'webhook_verify_token' => 'encrypted',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (AskevaAccount $account) {
            if (empty($account->webhook_key)) {
                $account->webhook_key = Str::random(32);
            }

            if (empty($account->webhook_verify_token)) {
                $account->webhook_verify_token = Str::random(32);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForTenant(Builder $query, int|string $tenantId): Builder
    {
        $column = config('askeva.multi_tenancy.tenant_column', 'tenant_id');

        return $query->where($column, $tenantId);
    }

    public function getTenantId(): int|string|null
    {
        $column = config('askeva.multi_tenancy.tenant_column', 'tenant_id');

        return $this->getAttribute($column);
    }

    public function getAskevaToken(): ?string
    {
        return $this->token;
    }

    public function getAskevaBaseUrl(): ?string
    {
        return $this->base_url;
    }

    public function getWebhookVerifyToken(): ?string
    {
        return $this->webhook_verify_token;
    }

    public function getWebhookKey(): ?string
    {
        return $this->webhook_key;
    }
}
