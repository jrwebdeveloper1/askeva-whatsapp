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

        Schema::create('askeva_accounts', function (Blueprint $table) use ($tenantColumn, $tenantIdType) {
            $table->id();

            match ($tenantIdType) {
                'uuid' => $table->uuid($tenantColumn)->index(),
                'string' => $table->string($tenantColumn, 191)->index(),
                default => $table->unsignedBigInteger($tenantColumn)->index(),
            };

            $table->string('name')->nullable();
            $table->string('business_phone_number_id', 50)->nullable()->index();
            $table->string('display_phone_number', 20)->nullable();
            $table->text('token')->nullable();
            $table->string('base_url')->nullable();
            $table->string('webhook_key', 64)->unique();
            $table->text('webhook_verify_token')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('askeva_accounts');
    }
};
