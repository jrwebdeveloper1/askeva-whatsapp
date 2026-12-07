<?php

use Illuminate\Support\Facades\Route;
use Askeva\WhatsApp\Http\Controllers\AskevaWebhookController;

Route::prefix(config('askeva.webhooks.prefix', 'askeva'))
    ->middleware(config('askeva.webhooks.middleware', []))
    ->group(function () {
        Route::get('/webhook', [AskevaWebhookController::class, 'verify'])->name('askeva.webhook.verify');
        Route::post('/webhook', [AskevaWebhookController::class, 'handle'])->name('askeva.webhook.handle');

        Route::get('/webhook/{tenantKey}', [AskevaWebhookController::class, 'verify'])->name('askeva.webhook.tenant.verify');
        Route::post('/webhook/{tenantKey}', [AskevaWebhookController::class, 'handle'])->name('askeva.webhook.tenant.handle');
    });
