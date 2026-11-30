<?php
// GET /api/payments/callback?reference=...  -> Paystack redirects the browser here after payment.
// Server-side verifies with Paystack, then redirects the browser back to the return_url.

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$reference = $_GET['reference'] ?? $_GET['trxref'] ?? null;
if ($reference === null) {
    json_error('Payment reference is missing', 400);
}

// 1. Server-side verify with Paystack (never trust the redirect alone).
$providerData = PaystackService::verify($reference);
if ($providerData === null) {
    // Verification failed — send browser to a failure page.
    $fallback = config('frontend_url') . '/payments/failed';
    header('Location: ' . $fallback . '?payment=failed&ref=' . rawurlencode($reference));
    exit;
}

// 2. Find our local payment record by provider_ref.
$stmt = db()->prepare('SELECT * FROM payments WHERE provider_ref = ? LIMIT 1');
$stmt->execute([$reference]);
$payment = $stmt->fetch();
if (!$payment) {
    $fallback = config('frontend_url') . '/payments/failed';
    header('Location: ' . $fallback . '?payment=not_found&ref=' . rawurlencode($reference));
    exit;
}

// 3. Idempotent: already processed this exact status.
$paystackStatus = $providerData['status'] ?? 'failed';      // 'success' | 'failed' | 'abandoned'
$internalStatus = PaystackService::mapStatus($paystackStatus);

if ($payment['status'] !== $internalStatus) {
    $db = db();
    $db->beginTransaction();
    try {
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
}

// 4. Redirect the browser back to the stored return_url (the page the user was on).
$returnUrl = $payment['return_url'] ?? config('frontend_url') . '/';
$sep       = strpos($returnUrl, '?') === false ? '?' : '&';
$redirect  = $returnUrl . $sep . 'payment=' . $internalStatus . '&ref=' . rawurlencode($reference);

header('Location: ' . $redirect, true, 302);
exit;
