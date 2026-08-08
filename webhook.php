<?php

require_once __DIR__ . '/src/SelcomClient.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true) ?? [];
$signature = $_SERVER['HTTP_DIGEST'] ?? '';

$logFile = __DIR__ . '/logs/webhooks.log';
if (!is_dir(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}

$entry = sprintf(
    "[%s] %s | Signature: %s\n",
    date('Y-m-d H:i:s'),
    json_encode($payload),
    $signature
);
file_put_contents($logFile, $entry, FILE_APPEND);

$orderId = $payload['order_id'] ?? null;
if (!$orderId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing order_id']);
    exit;
}

$resCode = $payload['resultcode'] ?? null;

if ($resCode === '000') {
    $logEntry = sprintf("[%s] SUCCESS: Order %s - TransID: %s\n", date('Y-m-d H:i:s'), $orderId, $payload['transid'] ?? 'N/A');
} else {
    $logEntry = sprintf("[%s] FAILED: Order %s - Result: %s\n", date('Y-m-d H:i:s'), $orderId, $payload['result'] ?? 'Unknown');
}

file_put_contents($logFile, $logEntry, FILE_APPEND);

http_response_code(200);
echo json_encode(['message' => 'Webhook received']);
