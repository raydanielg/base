# SelcomeAPI - Selcom PHP Integration

PHP API client for Selcom payment gateway (Tanzania). Mirrors the Django backend's `SelcomClient` functionality.

## Structure

```
selcomeapi/
├── .env              # Real Selcom credentials (NOT committed to git)
├── .env.example      # Template for .env
├── composer.json     # PHP dependencies
├── index.php         # API entry point (all endpoints)
├── webhook.php       # Webhook receiver for Selcom callbacks
├── logs/             # Webhook logs (auto-created)
└── src/
    ├── EnvLoader.php     # Loads .env variables
    └── SelcomClient.php  # Selcom API client (HMAC-SHA256 signing)
```

## Setup

1. Copy `.env.example` to `.env` and fill in real Selcom credentials:
   ```
   SELCOM_API_KEY=your_real_api_key
   SELCOM_API_SECRET=your_real_api_secret
   SELCOM_VENDOR_ID=your_real_vendor_id
   ```

2. Serve with PHP built-in server (dev) or Apache/Nginx (prod):
   ```bash
   php -S localhost:8080
   ```

## API Endpoints

All requests go through `index.php?action=...`:

### Create Order
```bash
POST /index.php?action=create-order
{
    "order_id": "SP-20260809-ABC123",
    "amount": 5000,
    "buyer_phone": "255712345678",
    "buyer_name": "John Doe",
    "buyer_email": "john@example.com"
}
```

### Wallet Push (USSD)
```bash
POST /index.php?action=wallet-push
{
    "order_id": "SP-20260809-ABC123",
    "msisdn": "255712345678"
}
```

### Order Status
```bash
GET /index.php?action=order-status&order_id=SP-20260809-ABC123
```

### Payout / Disbursement
```bash
POST /index.php?action=payout
{
    "transid": "PAYOUT-001",
    "amount": 10000,
    "msisdn": "255712345678",
    "channel": "MPESA"
}
```

### Webhook
Selcom sends payment callbacks to `webhook.php`. Configure the URL in `.env`:
```
SELCOM_WEBHOOK_URL=https://your-domain.com/webhook.php
```

## Security

- `.env` contains real secrets - add it to `.gitignore`
- HMAC-SHA256 signing matches Selcom's API spec
- Webhook signature verification should be implemented before production use
