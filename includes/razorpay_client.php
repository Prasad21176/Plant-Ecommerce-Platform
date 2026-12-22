<?php
declare(strict_types=1);

function aranoz_rzp_load_config_file(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $primaryConfig = 'C:/xampp/razorpay_config.php';
    if (is_file($primaryConfig) && is_readable($primaryConfig)) {
        $returned = require_once $primaryConfig;
        if (is_array($returned)) {
            if (!defined('RAZORPAY_KEY_ID') && isset($returned['key_id'])) {
                define('RAZORPAY_KEY_ID', (string)$returned['key_id']);
            }
            if (!defined('RAZORPAY_KEY_SECRET') && isset($returned['key_secret'])) {
                define('RAZORPAY_KEY_SECRET', (string)$returned['key_secret']);
            }
            if (!defined('RAZORPAY_WEBHOOK_SECRET') && isset($returned['webhook_secret'])) {
                define('RAZORPAY_WEBHOOK_SECRET', (string)$returned['webhook_secret']);
            }
            if (!defined('RAZORPAY_TEST_MODE') && isset($returned['test_mode'])) {
                define('RAZORPAY_TEST_MODE', (bool)$returned['test_mode']);
            }
        }
    }

    if (!defined('RAZORPAY_KEY_ID')) {
        define('RAZORPAY_KEY_ID', (string)(getenv('RAZORPAY_KEY_ID') ?: ''));
    }
    if (!defined('RAZORPAY_KEY_SECRET')) {
        define('RAZORPAY_KEY_SECRET', (string)(getenv('RAZORPAY_KEY_SECRET') ?: ''));
    }
    if (!defined('RAZORPAY_WEBHOOK_SECRET')) {
        define('RAZORPAY_WEBHOOK_SECRET', (string)(getenv('RAZORPAY_WEBHOOK_SECRET') ?: ''));
    }
    if (!defined('RAZORPAY_TEST_MODE')) {
        define('RAZORPAY_TEST_MODE', true);
    }
}

function aranoz_rzp_config(): array
{
    aranoz_rzp_load_config_file();

    return [
        'key_id'         => trim((string)RAZORPAY_KEY_ID),
        'key_secret'     => trim((string)RAZORPAY_KEY_SECRET),
        'webhook_secret' => trim((string)RAZORPAY_WEBHOOK_SECRET),
        'test_mode'      => (bool)RAZORPAY_TEST_MODE,
    ];
}

function aranoz_rzp_has_credentials(): bool
{
    $cfg = aranoz_rzp_config();
    $kid = $cfg['key_id'];
    $ksec = $cfg['key_secret'];

    if ($kid === '' || $ksec === '') {
        return false;
    }
    if (stripos($kid, 'REPLACE_WITH_') !== false || stripos($ksec, 'REPLACE_WITH_') !== false) {
        return false;
    }
    if (strpos($kid, 'rzp_') !== 0) {
        return false;
    }
    return true;
}

function aranoz_rzp_api_request(string $method, string $endpoint, ?array $payload = null): array
{
    $cfg = aranoz_rzp_config();
    $keyId = $cfg['key_id'];
    $keySecret = $cfg['key_secret'];

    if ($keyId === '' || $keySecret === '') {
        return ['ok' => false, 'http_code' => 0, 'error' => 'Razorpay API credentials are not configured.'];
    }

    $url = 'https://api.razorpay.com/v1/' . ltrim($endpoint, '/');
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $keyId . ':' . $keySecret);
    curl_setopt($ch, CURLOPT_TIMEOUT, 25);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

    $upper = strtoupper($method);
    if ($upper === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? [], JSON_THROW_ON_ERROR));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }

    $rawBody = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($rawBody === false || $curlErr !== '') {
        return ['ok' => false, 'http_code' => $httpCode, 'error' => 'Gateway request failed: ' . $curlErr];
    }

    $decoded = json_decode((string)$rawBody, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'http_code' => $httpCode, 'error' => 'Invalid response from Razorpay API.'];
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $msg = (string)($decoded['error']['description'] ?? $decoded['error']['code'] ?? 'Razorpay API error.');
        return ['ok' => false, 'http_code' => $httpCode, 'error' => $msg, 'data' => $decoded];
    }

    return ['ok' => true, 'http_code' => $httpCode, 'data' => $decoded];
}

function aranoz_rzp_verify_checkout_signature(string $orderId, string $paymentId, string $signature): bool
{
    $cfg = aranoz_rzp_config();
    $secret = $cfg['key_secret'];
    if ($secret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
        return false;
    }

    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
    return hash_equals($expected, $signature);
}

function aranoz_rzp_verify_webhook_signature(string $rawBody, string $signatureHeader): bool
{
    $cfg = aranoz_rzp_config();
    $webhookSecret = $cfg['webhook_secret'];
    if ($webhookSecret === '' || $rawBody === '' || $signatureHeader === '') {
        return false;
    }

    $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
    return hash_equals($expected, trim($signatureHeader));
}