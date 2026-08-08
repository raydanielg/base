<?php

require_once __DIR__ . '/src/SelcomClient.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

$client = new SelcomClient();

try {
    switch ($action) {
        case 'create-order':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                break;
            }
            $required = ['order_id', 'amount', 'buyer_phone'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    http_response_code(400);
                    echo json_encode(['error' => "Missing field: $field"]);
                    break 2;
                }
            }
            $result = $client->createOrder(
                $input['order_id'],
                (float)$input['amount'],
                $input['buyer_phone'],
                $input['buyer_name'] ?? null,
                $input['buyer_email'] ?? null
            );
            echo json_encode(['success' => true, 'data' => $result]);
            break;

        case 'wallet-push':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                break;
            }
            if (empty($input['order_id']) || empty($input['msisdn'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Missing order_id or msisdn']);
                break;
            }
            $result = $client->walletPush($input['order_id'], $input['msisdn']);
            echo json_encode(['success' => true, 'data' => $result]);
            break;

        case 'order-status':
            if (empty($input['order_id']) && empty($_GET['order_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Missing order_id']);
                break;
            }
            $orderId = $input['order_id'] ?? $_GET['order_id'];
            $result = $client->orderStatus($orderId);
            echo json_encode(['success' => true, 'data' => $result]);
            break;

        case 'payout':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                break;
            }
            $required = ['transid', 'amount', 'msisdn', 'channel'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    http_response_code(400);
                    echo json_encode(['error' => "Missing field: $field"]);
                    break 2;
                }
            }
            $result = $client->payout(
                $input['transid'],
                (float)$input['amount'],
                $input['msisdn'],
                $input['channel']
            );
            echo json_encode(['success' => true, 'data' => $result]);
            break;

        default:
            http_response_code(404);
            echo json_encode([
                'error' => 'Unknown action',
                'available_actions' => [
                    'create-order'  => 'POST - Create a new checkout order',
                    'wallet-push'   => 'POST - Trigger USSD push for mobile money',
                    'order-status'  => 'GET/POST - Check order payment status',
                    'payout'        => 'POST - Disbursement / payout',
                ],
            ]);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
