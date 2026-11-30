<?php

// Central service: talks to Paystack's transaction API.
// Pluggable into any module. No dependency on auth.
// Docs: https://paystack.com/docs/api/transaction/

class PaystackService
{
    private const BASE_URL = 'https://api.paystack.co';

    /** Initialize a Paystack transaction. Returns the provider data array or null on failure. */
    public static function initialize(array $payload): ?array
    {
        $secretKey = config('paystack.secret_key');
        if ($secretKey === '') {
            return null;
        }

        $ch = curl_init(self::BASE_URL . '/transaction/initialize');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $secretKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $http !== 200) {
            return null;
        }

        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['status']) || $data['status'] !== true) {
            return null;
        }
        return $data['data'] ?? null;
    }

    /** Verify a Paystack transaction by reference. Returns the data array or null on failure. */
    public static function verify(string $reference): ?array
    {
        $secretKey = config('paystack.secret_key');
        if ($secretKey === '') {
            return null;
        }

        $ch = curl_init(self::BASE_URL . '/transaction/verify/' . rawurlencode($reference));
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $secretKey,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $http !== 200) {
            return null;
        }

        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['status']) || $data['status'] !== true) {
            return null;
        }
        return $data['data'] ?? null;
    }

    /** Verify a Paystack webhook signature (x-paystack-signature header). */
    public static function verifyWebhookSignature(string $signature, string $body): bool
    {
        $secretKey = config('paystack.secret_key');
        if ($secretKey === '') {
            return false;
        }
        $computed = hash_hmac('sha512', $body, $secretKey);
        return hash_equals($computed, $signature);
    }

    /** Map Paystack gateway status to our internal status. */
    public static function mapStatus(string $paystackStatus): string
    {
        return match (strtolower($paystackStatus)) {
            'success' => 'succeeded',
            'failed'  => 'failed',
            'abandoned'=> 'failed',
            default   => 'failed',
        };
    }
}
