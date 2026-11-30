<?php
// POST /api/payments/webhook   -> Paystack webhook (no cookie).
// Verifies the x-paystack-signature, then acts idempotently on charge.success / charge.failed.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
$body      = file_get_contents('php://input');

if (!PaystackService::verifyWebhookSignature($signature, $body)) {
    http_response_code(401);
    json_response(['error' => 'Invalid signature'], 401);
}

$input = json_decode($body, true);
if (!is_array($input)) {
    json_error('Invalid payload', 400);
}

$event = $input['event'] ?? null;   // 'charge.success' | 'charge.failed' | 'charge.abandoned'
$data  = $input['data'] ?? [];
$ref   = $data['reference'] ?? null;
$status = $data['status'] ?? null;   // 'success' | 'failed' | 'abandoned'

if ($ref === null || $status === null) {
    json_error('reference and status are required', 422);
}

$internalStatus = PaystackService::mapStatus($status);
if (!in_array($internalStatus, ['succeeded', 'failed'], true)) {
    json_error('Unsupported status', 422);
}

$db = db();
$db->beginTransaction();
try {
    $stmt = $db->prepare('SELECT * FROM payments WHERE provider_ref = ? LIMIT 1');
    $stmt->execute([$ref]);
    $payment = $stmt->fetch();
    if (!$payment) {
        $db->rollBack();
        json_error('Payment not found', 404);
    }

    // Idempotent: already processed this exact status.
    if ($payment['status'] === $internalStatus) {
        $db->commit();
        json_response(['ok' => true, 'already' => true]);
    }

    $db->prepare('UPDATE payments SET status = ?, updated_at = datetime(\'now\') WHERE id = ?')
        ->execute([$internalStatus, $payment['id']]);

    if ($internalStatus === 'succeeded') {
        // Mark the order paid (only once).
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

json_response(['ok' => true]);
