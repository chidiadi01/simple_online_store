<?php
// POST /api/payments/initiate   { "orderId": "...", "returnUrl": "..." }   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$input    = json_input();
$orderId  = $input['orderId'] ?? null;
$returnUrl = $input['returnUrl'] ?? ($_SERVER['HTTP_REFERER'] ?? null);

if ($orderId === null) {
    json_error('orderId is required', 422);
}

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    json_error('Order not found', 404);
}
if ($order['user_id'] !== $user['id']) {
    json_error('You cannot pay for this order', 403);
}
if ($order['status'] !== 'pending') {
    json_error('Only pending orders can be paid', 409);
}

// Idempotency: reuse an existing pending payment if one exists.
$stmt = db()->prepare(
    'SELECT * FROM payments
     WHERE order_id = ? AND user_id = ? AND status = \'pending\'
     ORDER BY created_at DESC LIMIT 1'
);
$stmt->execute([$orderId, $user['id']]);
$existing = $stmt->fetch();
if ($existing) {
    json_response([
        'payment'       => $existing,
        'authorizationUrl' => $existing['provider_ref'] !== null
            ? 'https://api.paystack.co/transaction/verify/' . $existing['provider_ref']
            : null,
    ]);
}

// Build an absolute callback URL for Paystack to redirect the browser to.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$callbackUrl = $scheme . '://' . $host . '/api/payments/callback';

// Paystack reference: unique, only -, ., = and alphanumeric allowed.
$reference = str_replace('-', '', uuid4()); // uuid4 has hyphens; Paystack allows them but strip to be safe
$reference = substr($reference, 0, 30);     // keep it reasonably short

$payload = [
    'email'       => $user['email'],
    'amount'      => (int) $order['total'] * 100, // kobo (minor currency unit)
    'currency'    => config('paystack.currency'),
    'reference'   => $reference,
    'callback_url'=> $callbackUrl,
    'metadata'    => json_encode([
        'order_id'   => $orderId,
        'user_id'    => $user['id'],
        'return_url' => $returnUrl,
    ]),
];

$providerData = PaystackService::initialize($payload);
if ($providerData === null) {
    json_error('Payment provider unavailable', 503);
}

$paymentId = uuid4();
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

$stmt = db()->prepare('SELECT * FROM payments WHERE id = ? LIMIT 1');
$stmt->execute([$paymentId]);

json_response([
    'payment'        => $stmt->fetch(),
    'authorizationUrl'=> $providerData['authorization_url'] ?? null,
    'accessCode'     => $providerData['access_code'] ?? null,
], 201);
