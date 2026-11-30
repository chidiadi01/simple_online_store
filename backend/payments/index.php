<?php

require_once __DIR__ . '/../bootstrap.php';   // central: config, db(), json helpers — plug and play
require_once __DIR__ . '/../router.php';

route_dispatch(__DIR__ . '/controllers', [

    'POST /payments/initiate'     => ['PaymentInitiate', 'auth'],
    'GET /payments/verify/{ref}'  => ['PaymentVerify', 'auth'],
    'GET /payments/callback'      => 'PaymentCallback',   // Paystack redirects browser here after payment

    // Shareable payment links: let someone else pay for your order.
    'POST /payments/{id}/share-link' => ['PaymentShareLinkController', 'auth'],   // order owner generates link
    'GET /payments/shared/{token}'   => 'PaymentSharedPayController',             // public: anyone pays

    // Called by the payment provider, not by a browser: no cookie.
    // The controller must verify the provider's signature and be safe to run twice.
    'POST /payments/webhook'      => 'PaymentWebhook',
]);