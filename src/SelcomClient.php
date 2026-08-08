<?php

require_once __DIR__ . '/EnvLoader.php';

class SelcomClient
{
    private string $baseUrl;
    private string $apiKey;
    private string $apiSecret;
    private string $vendorId;
    private string $webhookUrl;

    public function __construct()
    {
        $this->baseUrl    = EnvLoader::get('SELCOM_BASE_URL', 'https://sandbox.selcom.co.tz/v1');
        $this->apiKey     = EnvLoader::get('SELCOM_API_KEY', '');
        $this->apiSecret  = EnvLoader::get('SELCOM_API_SECRET', '');
        $this->vendorId   = EnvLoader::get('SELCOM_VENDOR_ID', '');
        $this->webhookUrl = EnvLoader::get('SELCOM_WEBHOOK_URL', '');
    }

    private function generateDigest(array $payload, array $signedFields): string
    {
        $signedData = [];
        foreach ($signedFields as $field) {
            if (array_key_exists($field, $payload)) {
                $signedData[] = $field . '=' . $payload[$field];
            }
        }
        $dataString = implode('&', $signedData);
        return hash_hmac('sha256', $dataString, $this->apiSecret);
    }

    private function getHeaders(array $payload, array $signedFields): array
    {
        $timestamp = gmdate('Y-m-d\TH:i:s+00:00');
        $digest    = $this->generateDigest($payload, $signedFields);
        $authString = 'SELCOM ' . base64_encode($this->apiKey);

        return [
            'Authorization: ' . $authString,
            'Digest-Method: HS256',
            'Digest: ' . $digest,
            'Timestamp: ' . $timestamp,
            'Signed-Fields: ' . implode(',', $signedFields),
            'Content-Type: application/json',
            'Accept: application/json',
        ];
    }

    private function sendRequest(string $endpoint, array $payload, array $signedFields): array
    {
        $headers = $this->getHeaders($payload, $signedFields);
        $url = $this->baseUrl . $endpoint;
        $body = json_encode($payload);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new RuntimeException('cURL Error: ' . $error);
        }

        $data = json_decode($response, true);
        if ($httpCode >= 400) {
            $errorMsg = $data['message'] ?? $data['error'] ?? 'HTTP ' . $httpCode;
            throw new RuntimeException('Selcom API Error: ' . $errorMsg);
        }

        return $data ?? [];
    }

    public function createOrder(string $orderId, float $amount, string $buyerPhone, ?string $buyerName = null, ?string $buyerEmail = null): array
    {
        $payload = [
            'vendor'       => $this->vendorId,
            'order_id'     => $orderId,
            'buyer_name'   => $buyerName ?? 'SalamaPay Customer',
            'buyer_phone'  => $buyerPhone,
            'buyer_email'  => $buyerEmail ?? 'customer@salamapay.tz',
            'amount'       => (string)$amount,
            'currency'     => 'TZS',
            'no_of_items'  => 1,
            'webhook_url'  => $this->webhookUrl,
        ];
        $signedFields = ['vendor', 'order_id', 'buyer_phone', 'amount', 'currency'];
        return $this->sendRequest('/checkout/create-order', $payload, $signedFields);
    }

    public function walletPush(string $orderId, string $msisdn): array
    {
        $payload = [
            'vendor'   => $this->vendorId,
            'order_id' => $orderId,
            'msisdn'   => $msisdn,
        ];
        $signedFields = ['vendor', 'order_id', 'msisdn'];
        return $this->sendRequest('/checkout/wallet-push', $payload, $signedFields);
    }

    public function orderStatus(string $orderId): array
    {
        $payload = [
            'vendor'   => $this->vendorId,
            'order_id' => $orderId,
        ];
        $signedFields = ['vendor', 'order_id'];
        return $this->sendRequest('/checkout/order-status', $payload, $signedFields);
    }

    public function payout(string $transid, float $amount, string $msisdn, string $channel): array
    {
        $payload = [
            'vendor'   => $this->vendorId,
            'transid'  => $transid,
            'msisdn'   => $msisdn,
            'amount'   => (string)$amount,
            'currency' => 'TZS',
            'channel'  => $channel,
        ];
        $signedFields = ['vendor', 'transid', 'msisdn', 'amount', 'currency'];
        return $this->sendRequest('/disbursement/payout', $payload, $signedFields);
    }
}
