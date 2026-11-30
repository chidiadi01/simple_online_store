<?php
// POST /api/payments/{orderId}/share-link   -> generate a shareable payment link   (permission: auth)
// Body: { "returnUrl": "..." }   optional return URL for the payer after payment

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$orderId = $params['id'] ?? null;
if ($orderId === null) {
    json_error('orderId is required', 422);
}

$input = json_input();
$returnUrl = $input['returnUrl'] ?? null;

// Load the order and verify ownership.
$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    json_error('Order not found', 404);
}
if ($order['user_id'] !== $user['id']) {
    json_error('You cannot share a payment link for this order', 403);
}
if ($order['status'] !== 'pending') {
    json_error('Only pending orders can be shared', 409);
}

// Find or create a pending payment for this order.
$stmt = db()->prepare(
    'SELECT * FROM payments
     WHERE order_id = ? AND user_id = ? AND status = \'pending\'
     ORDER BY created_at DESC LIMIT 1'
);
$stmt->execute([$orderId, $user['id']]);
$payment = $stmt->fetch();

$created = false;
if (!$payment) {
    $paymentId = uuid4();
    $reference = substr(str_replace('-', '', $paymentId), 0, 30);

    // Initiate a Paystack transaction so we have an authorization_url to share.
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $callbackUrl = $scheme . '://' . $host . '/api/payments/callback';

    $payload = [
        'email'       => $user['email'],
        'amount'      => (int) $order['total'] * 100, // kobo
        'currency'    => config('paystack.currency'),
        'reference'   => $reference,
        'callback_url'=> $callbackUrl,
        'metadata'    => json_encode([
            'order_id'   => $orderId,
            'user_id'    => $user['id'],
            'return_url' => $returnUrl,
            'shared'     => true,
        ]),
    ];

    $providerData = PaystackService::initialize($payload);
    if ($providerData === null) {
        json_error('Payment provider unavailable', 503);
    }

    db()->prepare(
        'INSERT INTO payments (id, order_id, user_id, provider, provider_ref, access_code, amount, currency, return_url, status)
         VALUES (?, ?, ?, \'paystack\', ?, ?, ?, ?, ?, \'pending\')'
    )->execute([
        $paymentId,
        $orderId,
        $user['id'],
        $providerData['reference'] ?? $reference,
        $providerData['access_code'] ?? null,
        (int) $order['total'] * 100,
        config('paystack.currency'),
        $returnUrl,
    ]);

    $payment = [
        'id'            => $paymentId,
        'provider_ref'  => $providerData['reference'] ?? $reference,
        'amount'        => (int) $order['total'] * 100,
        'currency'      => config('paystack.currency'),
        'return_url'    => $returnUrl,
    ];
    $created = true;
}

// Generate (or rotate) the share token.
$shareToken = bin2hex(random_bytes(16));
db()->prepare(
    'UPDATE payments SET share_token = ?, share_created_at = datetime(\'now\') WHERE id = ?'
)->execute([$shareToken, $payment['id']]);

$shareUrl = config('frontend_url') . '/pay/shared/' . $shareToken;

json_response([
    'paymentId'  => $payment['id'],
    'shareToken' => $shareToken,
    'shareUrl'   => $shareUrl,
    'amount'     => $payment['amount'],
    'currency'   => $payment['currency'],
    'created'    => $created,
], $created ? 201 : 200);
