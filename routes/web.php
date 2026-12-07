<?php

use Illuminate\Support\Facades\Route;
use Askeva\WhatsApp\Http\Controllers\AskevaSettingsController;

Route::prefix(config('askeva.config_ui.prefix', 'askeva/settings'))
    ->middleware(config('askeva.config_ui.middleware', ['web', 'auth']))
    ->group(function () {
        Route::get('/', [AskevaSettingsController::class, 'edit'])->name('askeva.settings.edit');
        Route::post('/', [AskevaSettingsController::class, 'update'])->name('askeva.settings.update');
        Route::post('/regenerate-key', [AskevaSettingsController::class, 'regenerateKey'])->name('askeva.settings.regenerate-key');
    });
