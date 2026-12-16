
<?php

/**
 * Razorpay API helper
 * Handles order creation and payment signature verification.
 */

// Load private credentials from outside htdocs.
$configPath = dirname(__DIR__, 3) . '/private/razorpay_config.php';

if (!file_exists($configPath)) {
    throw new RuntimeException('Razorpay configuration file not found.');
}

require_once $configPath;

if (!defined('RAZORPAY_KEY_ID') || !defined('RAZORPAY_KEY_SECRET')) {
    throw new RuntimeException('Razorpay credentials are not configured.');
}

/**
 * Send an authenticated request to Razorpay.
 */
function razorpay_api_request(string $method, string $endpoint, ?array $payload = null): array
{
    $ch = curl_init('https://api.razorpay.com/v1/' . ltrim($endpoint, '/'));

    $headers = ['Content-Type: application/json'];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);

    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Razorpay connection failed: ' . $error);
    }

    curl_close($ch);

    $data = json_decode($response, true);

    if (!is_array($data)) {
        throw new RuntimeException('Invalid response received from Razorpay.');
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $message = $data['error']['description'] ?? 'Razorpay API request failed.';
        throw new RuntimeException($message);
    }

    return $data;
}

/**
 * Create a Razorpay Order.
 * Amount must be provided in paise.
 */
function razorpay_create_order(
    int $amountPaise,
    string $receipt,
    array $notes = []
): array {

    if ($amountPaise <= 0) {
        throw new InvalidArgumentException('Payment amount must be greater than zero.');
    }

    return razorpay_api_request('POST', 'orders', [
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => $receipt,
        'notes' => $notes,
    ]);
}

/**
 * Verify Razorpay payment signature.
 */
function razorpay_verify_signature(
    string $orderId,
    string $paymentId,
    string $signature
): bool {

    $expectedSignature = hash_hmac(
        'sha256',
        $orderId . '|' . $paymentId,
        RAZORPAY_KEY_SECRET
    );

    return hash_equals($expectedSignature, $signature);
}


/**
 * Retrieve payment details directly from Razorpay.
 */
function razorpay_fetch_payment(string $paymentId): array
{
    if ($paymentId === '') {
        throw new InvalidArgumentException('Payment ID is missing.');
    }

    return razorpay_api_request(
        'GET',
        'payments/' . rawurlencode($paymentId)
    );
}
