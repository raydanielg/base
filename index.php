<?php

require_once __DIR__ . '/src/SelcomClient.php';
require_once __DIR__ . '/src/EnvLoader.php';

header('Content-Type: application/json');
header('X-Powered-By: SelcomeAPI');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

function sendResponse(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

function maskKey(string $key): string
{
    if (strlen($key) <= 8) {
        return str_repeat('*', strlen($key));
    }
    return substr($key, 0, 4) . str_repeat('*', strlen($key) - 8) . substr($key, -4);
}

switch ($action) {
    case 'status':
        $apiKey    = EnvLoader::get('SELCOM_API_KEY', '');
        $apiSecret = EnvLoader::get('SELCOM_API_SECRET', '');
        $vendorId  = EnvLoader::get('SELCOM_VENDOR_ID', '');
        $baseUrl   = EnvLoader::get('SELCOM_BASE_URL', '');

        $missing = [];
        if (empty($apiKey))    $missing[] = 'SELCOM_API_KEY';
        if (empty($apiSecret)) $missing[] = 'SELCOM_API_SECRET';
        if (empty($vendorId))  $missing[] = 'SELCOM_VENDOR_ID';

        if (!empty($missing)) {
            sendResponse(503, [
                'status'        => 'not_configured',
                'message'       => 'Selcom API credentials are not fully configured',
                'missing_env'   => $missing,
                'base_url'      => $baseUrl,
                'timestamp'     => gmdate('Y-m-d\\TH:i:s\\Z'),
            ]);
        }

        $client = new SelcomClient();
        $testOrderId = 'TEST-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

        try {
            $result = $client->orderStatus($testOrderId);
            $resultCode = $result['resultcode'] ?? null;
            $resultDesc = $result['result'] ?? '';

            if ($resultCode === 'ILC' || str_contains(strtolower($resultDesc), 'invalid')) {
                sendResponse(401, [
                    'status'        => 'invalid_credentials',
                    'message'       => 'Selcom credentials are invalid or unauthorized',
                    'result_code'   => $resultCode,
                    'timestamp'     => gmdate('Y-m-d\\TH:i:s\\Z'),
                ]);
            }

            sendResponse(200, [
                'status'        => 'operational',
                'message'       => 'Selcom API credentials are valid and reachable',
                'vendor_id'     => $vendorId,
                'api_key_mask'  => maskKey($apiKey),
                'base_url'      => $baseUrl,
                'result_code'   => $resultCode,
                'result_desc'   => $resultDesc,
                'timestamp'     => gmdate('Y-m-d\\TH:i:s\\Z'),
            ]);

        } catch (Exception $e) {
            $errorMsg = $e->getMessage();

            if (str_contains($errorMsg, '401') || str_contains($errorMsg, '403')) {
                sendResponse(401, [
                    'status'    => 'invalid_credentials',
                    'message'   => 'Authentication failed - check API key and secret',
                    'timestamp' => gmdate('Y-m-d\\TH:i:s\\Z'),
                ]);
            }

            if (str_contains($errorMsg, 'curl') || str_contains($errorMsg, 'Connection')) {
                sendResponse(503, [
                    'status'    => 'unreachable',
                    'message'   => 'Cannot reach Selcom API server',
                    'base_url'  => $baseUrl,
                    'timestamp' => gmdate('Y-m-d\\TH:i:s\\Z'),
                ]);
            }

            sendResponse(500, [
                'status'    => 'error',
                'message'   => 'Unexpected error during credential verification',
                'timestamp' => gmdate('Y-m-d\\TH:i:s\\Z'),
            ]);
        }
        break;

    case 'create-order':
        $client = new SelcomClient();
        try {
            if ($method !== 'POST') {
                sendResponse(405, ['error' => 'Method not allowed']);
            }
            $required = ['order_id', 'amount', 'buyer_phone'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    sendResponse(400, ['error' => "Missing field: $field"]);
                }
            }
            $result = $client->createOrder(
                $input['order_id'],
                (float)$input['amount'],
                $input['buyer_phone'],
                $input['buyer_name'] ?? null,
                $input['buyer_email'] ?? null
            );
            sendResponse(201, ['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            sendResponse(500, ['error' => $e->getMessage()]);
        }
        break;

    case 'wallet-push':
        $client = new SelcomClient();
        try {
            if ($method !== 'POST') {
                sendResponse(405, ['error' => 'Method not allowed']);
            }
            if (empty($input['order_id']) || empty($input['msisdn'])) {
                sendResponse(400, ['error' => 'Missing order_id or msisdn']);
            }
            $result = $client->walletPush($input['order_id'], $input['msisdn']);
            sendResponse(200, ['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            sendResponse(500, ['error' => $e->getMessage()]);
        }
        break;

    case 'order-status':
        $client = new SelcomClient();
        try {
            $orderId = $input['order_id'] ?? $_GET['order_id'] ?? '';
            if (empty($orderId)) {
                sendResponse(400, ['error' => 'Missing order_id']);
            }
            $result = $client->orderStatus($orderId);
            sendResponse(200, ['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            sendResponse(500, ['error' => $e->getMessage()]);
        }
        break;

    case 'payout':
        $client = new SelcomClient();
        try {
            if ($method !== 'POST') {
                sendResponse(405, ['error' => 'Method not allowed']);
            }
            $required = ['transid', 'amount', 'msisdn', 'channel'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    sendResponse(400, ['error' => "Missing field: $field"]);
                }
            }
            $result = $client->payout(
                $input['transid'],
                (float)$input['amount'],
                $input['msisdn'],
                $input['channel']
            );
            sendResponse(200, ['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            sendResponse(500, ['error' => $e->getMessage()]);
        }
        break;

    default:
        sendResponse(404, [
            'error' => 'Unknown action',
            'available_actions' => [
                'status'        => 'GET - Check if Selcom credentials are valid and API is reachable',
                'create-order'  => 'POST - Create a new checkout order',
                'wallet-push'   => 'POST - Trigger USSD push for mobile money',
                'order-status'  => 'GET/POST - Check order payment status',
                'payout'        => 'POST - Disbursement / payout',
            ],
        ]);
        break;
}
