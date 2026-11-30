<?php
// GET /api/payments/verify/{ref}   -> verify a payment's status with Paystack server-side   (permission: auth)

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = Auth::require();

$ref = $params['ref'] ?? null;
if ($ref === null) {
    json_error('Payment reference is required', 422);
}

$stmt = db()->prepare('SELECT * FROM payments WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$ref, $user['id']]);
$payment = $stmt->fetch();
if (!$payment) {
    json_error('Payment not found', 404);
}

// Server-side verify with Paystack to get the authoritative status.
$providerData = PaystackService::verify($payment['provider_ref'] ?? $ref);
if ($providerData !== null) {
    $paystackStatus = $providerData['status'] ?? 'failed';
    $internalStatus = PaystackService::mapStatus($paystackStatus);

    if ($payment['status'] !== $internalStatus) {
        $db = db();
        $db->beginTransaction();
        try {
            $db->prepare('UPDATE payments SET status = ?, updated_at = datetime(\'now\') WHERE id = ?')
                ->execute([$internalStatus, $payment['id']]);

            if ($internalStatus === 'succeeded') {
                $stmt = $db->prepare('SELECT * FROM orders WHERE id = ? AND status = \'pending\' LIMIT 1');
                $stmt->execute([$payment['order_id']]);
                if ($order = $stmt->fetch()) {
                    $db->prepare('UPDATE orders SET status = \'paid\', updated_at = datetime(\'now\') WHERE id = ?')
                        ->execute([$order['id']]);
                }
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    $stmt = db()->prepare('SELECT * FROM payments WHERE id = ? LIMIT 1');
    $stmt->execute([$ref]);
    $payment = $stmt->fetch();
}

json_response([
    'payment'   => $payment,
    'gatewayResponse' => $providerData['gateway_response'] ?? null,
]);
