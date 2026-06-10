# Easy Payment PHP SDK

Official PHP SDK for the [Easy Payment](https://easypayment.com) Gateway API. Create payments, verify transactions, process refunds, and validate webhook notifications with a clean, framework-agnostic PHP API.

---

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP         | >= 8.0  |
| ext-json    | *       |
| ext-curl    | *       |

---

## Installation

Install the SDK via Composer:

```bash
composer require easypayment/php-sdk
```

---

## Quick Start

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use EasyPayment\Client;

// Initialize the client with your credentials
$client = new Client(
    merchantId: 'your_merchant_id',
    apiKey: 'your_api_key',
    baseUrl: 'https://sandbox-api.easypayment.com',
    webhookSecret: 'your_webhook_secret'  // optional, needed for webhooks
);

// Create a payment
$payment = $client->createPayment(99.99, 'card', [
    'slug' => 'order-12345',
    'customerName' => 'John Doe',
    'customerEmail' => 'john@example.com',
    'customerPhone' => '+1234567890',
]);

echo $payment->getTrxId();       // EP-ABC123XYZ
echo $payment->getPaymentUrl();   // https://sandbox-pay.easypayment.com/checkout/EP-ABC123XYZ
echo $payment->getStatus();       // pending
```

---

## API Reference

### Constructor

```php
new Client(string $merchantId, string $apiKey, string $baseUrl, ?string $webhookSecret = null)
```

| Parameter       | Type     | Required | Description                                       |
|----------------|----------|----------|---------------------------------------------------|
| `$merchantId`  | `string` | Yes      | Your merchant identifier from Easy Payment         |
| `$apiKey`      | `string` | Yes      | Your API key for authentication                    |
| `$baseUrl`     | `string` | Yes      | Gateway API base URL (sandbox or live)             |
| `$webhookSecret` | `?string` | No    | Secret for webhook signature verification          |

**Environments:**
- **Sandbox**: `https://sandbox-api.easypayment.com`
- **Live**: `https://api.easypayment.com`

---

### `createPayment()`

Create a new payment through the Easy Payment Gateway.

```php
public function createPayment(float|int $amount, string $method, array $customerData): Payment
```

**Parameters:**

| Parameter                  | Type         | Required | Description                       |
|---------------------------|--------------|----------|-----------------------------------|
| `$amount`                 | `float\|int` | Yes      | Payment amount (must be positive) |
| `$method`                 | `string`     | Yes      | Payment method (e.g., 'card')     |
| `$customerData`           | `array`      | Yes      | Customer information (see below)  |

**`$customerData` keys:**

| Key              | Type     | Required | Description           |
|-----------------|----------|----------|-----------------------|
| `slug`          | `string` | Yes      | Unique payment slug   |
| `customerName`  | `string` | Yes      | Customer's full name  |
| `customerEmail` | `string` | Yes      | Customer's email      |
| `customerPhone` | `string` | Yes      | Customer's phone      |

**Returns:** `Payment` model

**Example:**

```php
use EasyPayment\Client;

$client = new Client('merchant_123', 'sk_live_xxx', 'https://api.easypayment.com');

try {
    $payment = $client->createPayment(149.99, 'card', [
        'slug' => 'INV-2024-001',
        'customerName' => 'John Doe',
        'customerEmail' => 'john@example.com',
        'customerPhone' => '+1234567890',
    ]);

    // Access payment details
    echo $payment->getTrxId();         // EP-ABC123XYZ
    echo $payment->getPaymentUrl();     // https://pay.easypayment.com/checkout/EP-ABC123XYZ
    echo $payment->getAmount();         // 149.99
    echo $payment->getStatus();         // pending
    echo $payment->getMethod();         // card
    echo $payment->getCustomerName();   // John Doe
    echo $payment->getCustomerEmail();  // john@example.com

    // Check payment status
    if ($payment->isPending()) {
        // Redirect customer to payment page
        header('Location: ' . $payment->getPaymentUrl());
        exit;
    }

    // Get raw API response data
    $rawData = $payment->getRawData();

    // Convert to array
    $array = $payment->toArray();

} catch (\EasyPayment\Exceptions\ValidationException $e) {
    // Client-side validation error
    echo 'Validation failed for field "' . $e->getField() . '": ' . $e->getMessage();
} catch (\EasyPayment\Exceptions\ApiException $e) {
    // API error
    echo 'API error: ' . $e->getMessage() . ' (code: ' . $e->getCode() . ')';
}
```

---

### `verifyPayment()`

Verify the current status of a payment by its transaction ID.

```php
public function verifyPayment(string $trxId): Verification
```

**Parameters:**

| Parameter | Type     | Required | Description    |
|-----------|----------|----------|----------------|
| `$trxId`  | `string` | Yes      | Transaction ID |

**Returns:** `Verification` model

**Example:**

```php
use EasyPayment\Client;

$client = new Client('merchant_123', 'sk_live_xxx', 'https://api.easypayment.com');

try {
    $verification = $client->verifyPayment('EP-ABC123XYZ');

    echo $verification->getTrxId();         // EP-ABC123XYZ
    echo $verification->getStatus();         // completed
    echo $verification->getAmount();         // 149.99
    echo $verification->getCompletedAt();    // 2024-01-15T10:30:00Z

    // Status checks
    if ($verification->isCompleted()) {
        // Payment is successful — fulfill the order
        fulfillOrder($verification->getTrxId());
    } elseif ($verification->isPending()) {
        // Payment is still being processed
        echo 'Payment is still pending.';
    } elseif ($verification->isFailed()) {
        // Payment has failed
        echo 'Payment has failed.';
    } elseif ($verification->isRefunded()) {
        // Payment has been refunded
        echo 'Payment has been refunded.';
    }

    // Get raw API response data
    $rawData = $verification->getRawData();

    // Convert to array
    $array = $verification->toArray();

} catch (\EasyPayment\Exceptions\ValidationException $e) {
    echo 'Invalid transaction ID: ' . $e->getMessage();
} catch (\EasyPayment\Exceptions\ApiException $e) {
    echo 'Verification failed: ' . $e->getMessage();
}
```

---

### `refundPayment()`

Refund a completed payment by its transaction ID.

```php
public function refundPayment(string $trxId): array
```

**Parameters:**

| Parameter | Type     | Required | Description    |
|-----------|----------|----------|----------------|
| `$trxId`  | `string` | Yes      | Transaction ID |

**Returns:** `array` — The raw API response with refund details

**Example:**

```php
use EasyPayment\Client;

$client = new Client('merchant_123', 'sk_live_xxx', 'https://api.easypayment.com');

try {
    $response = $client->refundPayment('EP-ABC123XYZ');

    echo $response['trxId'];           // EP-ABC123XYZ
    echo $response['status'];           // refunded
    echo $response['refundAmount'];     // 149.99

} catch (\EasyPayment\Exceptions\ValidationException $e) {
    echo 'Invalid transaction ID: ' . $e->getMessage();
} catch (\EasyPayment\Exceptions\ApiException $e) {
    echo 'Refund failed: ' . $e->getMessage();
}
```

---

### `handleWebhook()`

Validate and process an incoming webhook (IPN) notification.

```php
public function handleWebhook(array $payload, ?string $signature = null): array
```

**Parameters:**

| Parameter    | Type     | Required | Description                               |
|-------------|----------|----------|-------------------------------------------|
| `$payload`  | `array`  | Yes      | Decoded JSON payload from the request body |
| `$signature` | `?string` | Yes     | HMAC signature from the `X-EasyPayment-Signature` header |

**Returns:** `array` — The verified webhook payload data

**How Webhook Verification Works:**

1. When a payment status changes, Easy Payment sends a POST request to your webhook URL.
2. The request includes an `X-EasyPayment-Signature` header containing an HMAC-SHA256 signature.
3. The signature is computed as: `HMAC-SHA256(json_encode($payload), $webhookSecret)`
4. The SDK verifies the signature using a timing-safe comparison (`hash_equals`) to prevent timing attacks.
5. If valid, the decoded payload is returned; otherwise, a `WebhookException` is thrown.

**Example:**

```php
use EasyPayment\Client;
use EasyPayment\Exceptions\WebhookException;

$client = new Client(
    'merchant_123',
    'sk_live_xxx',
    'https://api.easypayment.com',
    webhookSecret: 'your_webhook_secret'
);

// In your webhook endpoint handler:
$payload = json_decode(file_get_contents('php://input'), true);
$signature = $_SERVER['HTTP_X_EASYPAYMENT_SIGNATURE'] ?? null;

try {
    $data = $client->handleWebhook($payload, $signature);

    // Process the verified webhook data
    $trxId = $data['trxId'];
    $status = $data['status'];
    $amount = $data['amount'];

    switch ($status) {
        case 'completed':
            // Mark order as paid
            updateOrderStatus($trxId, 'paid');
            sendConfirmationEmail($trxId);
            break;
        case 'failed':
            // Mark order as failed
            updateOrderStatus($trxId, 'failed');
            break;
        case 'refunded':
            // Handle refund
            updateOrderStatus($trxId, 'refunded');
            break;
    }

    // Respond with 200 OK to acknowledge receipt
    http_response_code(200);
    echo json_encode(['success' => true]);

} catch (WebhookException $e) {
    // Signature verification failed — do NOT process the data
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
```

---

## Error Handling

The SDK uses a hierarchy of exception classes for different error scenarios:

### Exception Classes

| Exception                  | Extends                    | Description                                        |
|---------------------------|----------------------------|----------------------------------------------------|
| `ValidationException`     | `InvalidArgumentException` | Invalid or missing input parameters                 |
| `ApiException`            | `RuntimeException`         | API request failure or error response               |
| `WebhookException`        | `RuntimeException`         | Webhook signature verification or payload error     |

### ValidationException

Thrown before an API request is made when input validation fails.

```php
use EasyPayment\Exceptions\ValidationException;

try {
    $client->createPayment(0, 'card', [...]); // Invalid amount
} catch (ValidationException $e) {
    echo $e->getField();    // "amount"
    echo $e->getMessage();  // The "amount" parameter is invalid: must be a positive number
}

// Static constructors
ValidationException::required('customerEmail');  // For missing/empty fields
ValidationException::invalid('amount', 'must be positive');  // For invalid values
```

### ApiException

Thrown when the API request fails due to network issues or error responses.

```php
use EasyPayment\Exceptions\ApiException;

try {
    $client->verifyPayment('EP-NONEXISTENT');
} catch (ApiException $e) {
    echo $e->getMessage();  // API error [404]: Transaction not found
    echo $e->getCode();     // 404
}

// Static constructors
ApiException::fromResponse(500, 'Internal Server Error');
ApiException::connectionError('Connection timed out');
```

### WebhookException

Thrown when webhook processing or signature verification fails.

```php
use EasyPayment\Exceptions\WebhookException;

try {
    $client->handleWebhook($payload, $invalidSignature);
} catch (WebhookException $e) {
    echo $e->getMessage();  // Webhook signature verification failed...
}

// Static constructors
WebhookException::invalidSignature();      // Signature mismatch
WebhookException::missingSignature();      // No signature header
WebhookException::secretNotConfigured();   // No webhook secret set
WebhookException::invalidPayload('reason'); // Malformed payload
```

### Comprehensive Error Handling

```php
use EasyPayment\Client;
use EasyPayment\Exceptions\ValidationException;
use EasyPayment\Exceptions\ApiException;
use EasyPayment\Exceptions\WebhookException;

try {
    $payment = $client->createPayment(99.99, 'card', [
        'slug' => 'order-123',
        'customerName' => 'John Doe',
        'customerEmail' => 'john@example.com',
        'customerPhone' => '+1234567890',
    ]);
} catch (ValidationException $e) {
    // Client-side validation error — fix the input
    error_log("Validation error on field '{$e->getField()}': {$e->getMessage()}");
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);

} catch (ApiException $e) {
    // API/network error — check the code and retry if appropriate
    error_log("API error [{$e->getCode()}]: {$e->getMessage()}");

    if ($e->getCode() >= 500) {
        // Server error — safe to retry
        echo 'Service temporarily unavailable. Please try again.';
    } elseif ($e->getCode() === 401) {
        // Authentication error — check your API key
        echo 'Authentication failed. Check your API credentials.';
    } elseif ($e->getCode() === 429) {
        // Rate limited — back off and retry
        echo 'Too many requests. Please wait and try again.';
    } else {
        echo 'Payment processing failed. Please contact support.';
    }

} catch (\Throwable $e) {
    // Catch-all for unexpected errors
    error_log("Unexpected error: {$e->getMessage()}");
    echo 'An unexpected error occurred.';
}
```

---

## Models

### Payment Model

Returned by `createPayment()`. Provides typed access to payment data.

| Method               | Return Type | Description                        |
|---------------------|-------------|------------------------------------|
| `getTrxId()`        | `string`    | Transaction ID                     |
| `getStatus()`       | `string`    | Payment status                     |
| `getAmount()`       | `float`     | Payment amount                     |
| `getMethod()`       | `string`    | Payment method                     |
| `getPaymentUrl()`   | `string`    | Checkout URL for customer redirect |
| `getCustomerName()` | `string`    | Customer name                      |
| `getCustomerEmail()`| `string`    | Customer email                     |
| `getCustomerPhone()`| `string`    | Customer phone                     |
| `getSlug()`         | `string`    | Payment slug                       |
| `getRawData()`      | `array`     | Raw API response data              |
| `isPending()`       | `bool`      | Check if status is 'pending'       |
| `isCompleted()`     | `bool`      | Check if status is 'completed'     |
| `isFailed()`        | `bool`      | Check if status is 'failed'        |
| `toArray()`         | `array`     | Convert to associative array       |

### Verification Model

Returned by `verifyPayment()`. Provides typed access to verification data.

| Method               | Return Type | Description                        |
|---------------------|-------------|------------------------------------|
| `getTrxId()`        | `string`    | Transaction ID                     |
| `getStatus()`       | `string`    | Payment status                     |
| `getAmount()`       | `float`     | Payment amount                     |
| `getMethod()`       | `string`    | Payment method                     |
| `getCustomerName()` | `string`    | Customer name                      |
| `getCustomerEmail()`| `string`    | Customer email                     |
| `getCustomerPhone()`| `string`    | Customer phone                     |
| `getCompletedAt()`  | `string`    | Completion timestamp (ISO 8601)    |
| `getRawData()`      | `array`     | Raw API response data              |
| `isPending()`       | `bool`      | Check if status is 'pending'       |
| `isCompleted()`     | `bool`      | Check if status is 'completed'     |
| `isFailed()`        | `bool`      | Check if status is 'failed'        |
| `isRefunded()`      | `bool`      | Check if status is 'refunded'      |
| `toArray()`         | `array`     | Convert to associative array       |

---

## Testing

Run the test suite with PHPUnit:

```bash
composer install
vendor/bin/phpunit
```

Run with verbose output:

```bash
vendor/bin/phpunit --testdox
```

---

## Security

- **Never expose your API key** in client-side code, public repositories, or logs.
- **Always verify webhook signatures** before processing payment updates.
- **Use HTTPS** for your webhook endpoints to protect data in transit.
- **Use `hash_equals`** for signature comparison to prevent timing attacks (the SDK does this automatically).
- **Rotate your API key and webhook secret** periodically.
- **Use the sandbox environment** for all testing before going live.

---

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
