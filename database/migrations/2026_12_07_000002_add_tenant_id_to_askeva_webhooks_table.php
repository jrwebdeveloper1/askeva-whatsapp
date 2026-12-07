<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tenantColumn = config('askeva.multi_tenancy.tenant_column', 'tenant_id');
        $tenantIdType = config('askeva.multi_tenancy.tenant_id_type', 'bigint');

        if (!Schema::hasColumn('askeva_webhooks', $tenantColumn)) {
            Schema::table('askeva_webhooks', function (Blueprint $table) use ($tenantColumn, $tenantIdType) {
                match ($tenantIdType) {
                    'uuid' => $table->uuid($tenantColumn)->nullable()->after('id')->index(),
                    'string' => $table->string($tenantColumn, 191)->nullable()->after('id')->index(),
                    default => $table->unsignedBigInteger($tenantColumn)->nullable()->after('id')->index(),
                };
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tenantColumn = config('askeva.multi_tenancy.tenant_column', 'tenant_id');

        if (Schema::hasColumn('askeva_webhooks', $tenantColumn)) {
            Schema::table('askeva_webhooks', function (Blueprint $table) use ($tenantColumn) {
                $table->dropIndex([$tenantColumn]);
                $table->dropColumn($tenantColumn);
            });
        }
    }
};
