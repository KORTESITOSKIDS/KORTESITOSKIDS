<?php

use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
use App\Http\Middleware\VerifyWhatsAppWebhookSignature;
use Illuminate\Support\Facades\Route;

Route::get('/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/whatsapp', [WhatsAppWebhookController::class, 'receive'])
    ->middleware(VerifyWhatsAppWebhookSignature::class);
