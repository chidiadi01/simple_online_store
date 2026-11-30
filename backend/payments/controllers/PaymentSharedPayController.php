<?php
// GET /api/payments/shared/{token}   -> public: anyone can pay for a shared order   (no auth)
// Returns a Paystack authorization_url that the payer's browser is redirected to.

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$token = $params['token'] ?? null;
if ($token === null) {
    json_error('Share token is required', 422);
}

$stmt = db()->prepare(
    'SELECT p.*, o.id AS order_id, o.status AS order_status, o.total AS order_total
     FROM payments p
     JOIN orders o ON o.id = p.order_id
     WHERE p.share_token = ? LIMIT 1'
);
$stmt->execute([$token]);
$payment = $stmt->fetch();
if (!$payment) {
    json_error('Invalid or expired payment link', 404);
}
if ($payment['order_status'] !== 'pending') {
    json_error('This order has already been paid or cancelled', 409);
}
if ($payment['status'] !== 'pending') {
    json_error('This payment link has already been used', 409);
}

// If we don't have a provider_ref yet (e.g. DB restored from backup), initiate now.
if ($payment['provider_ref'] === null || $payment['provider_ref'] === '') {
    $reference = substr(str_replace('-', '', $payment['id']), 0, 30);

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $callbackUrl = $scheme . '://' . $host . '/api/payments/callback';

    $payload = [
        'email'       => '', // payer's email will be collected on Paystack checkout
        'amount'      => (int) $payment['amount'],
        'currency'    => $payment['currency'] ?? config('paystack.currency'),
        'reference'   => $reference,
        'callback_url'=> $callbackUrl,
        'metadata'    => json_encode([
            'order_id'   => $payment['order_id'],
            'user_id'    => $payment['user_id'],
            'return_url' => $payment['return_url'],
            'shared'     => true,
        ]),
    ];

    $providerData = PaystackService::initialize($payload);
    if ($providerData === null) {
        json_error('Payment provider unavailable', 503);
    }

    db()->prepare(
        'UPDATE payments SET provider_ref = ?, access_code = ? WHERE id = ?'
    )->execute([
        $providerData['reference'] ?? $reference,
        $providerData['access_code'] ?? null,
        $payment['id'],
    ]);

    $payment['provider_ref'] = $providerData['reference'] ?? $reference;
    $payment['authorization_url'] = $providerData['authorization_url'] ?? ('https://checkout.paystack.com/' . ($providerData['access_code'] ?? ''));
}

// Ensure authorization_url is always present (construct from access_code if missing).
if (empty($payment['authorization_url']) && !empty($payment['access_code'])) {
    $payment['authorization_url'] = 'https://checkout.paystack.com/' . $payment['access_code'];
}

json_response([
    'paymentId'       => $payment['id'],
    'orderId'         => $payment['order_id'],
    'amount'          => $payment['amount'],
    'currency'        => $payment['currency'],
    'authorizationUrl'=> $payment['authorization_url'],
    'accessCode'      => $payment['access_code'],
    'returnUrl'       => $payment['return_url'],
]);
