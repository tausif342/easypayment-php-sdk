<?php

declare(strict_types=1);

namespace EasyPayment;

use EasyPayment\Exceptions\ApiException;
use EasyPayment\Exceptions\ValidationException;
use EasyPayment\Exceptions\WebhookException;
use EasyPayment\Http\HttpClient;
use EasyPayment\Models\Payment;
use EasyPayment\Models\Verification;

/**
 * Easy Payment SDK Client
 *
 * The main entry point for interacting with the Easy Payment Gateway API.
 * Provides methods for creating payments, verifying payment status,
 * processing refunds, and validating webhook signatures.
 *
 * Usage:
 *   $client = new Client('merchant_123', 'sk_live_xxx', 'https://api.easypayment.com');
 *   $payment = $client->createPayment(99.99, 'card', ['customerName' => 'John', ...]);
 */
class Client
{
    /**
     * The HTTP client used for API communication.
     */
    protected HttpClient $http;

    /**
     * The merchant ID for identifying the account.
     */
    protected string $merchantId;

    /**
     * The webhook secret for signature verification.
     */
    protected string $webhookSecret;

    /**
     * Create a new EasyPayment Client instance.
     *
     * @param string      $merchantId    Your merchant identifier from Easy Payment
     * @param string      $apiKey        Your API key for authentication
     * @param string      $baseUrl       The gateway API base URL
     * @param string|null $webhookSecret Optional secret for webhook signature verification
     */
    public function __construct(
        string $merchantId,
        string $apiKey,
        string $baseUrl,
        ?string $webhookSecret = null
    ) {
        $this->merchantId = $merchantId;
        $this->webhookSecret = $webhookSecret ?? '';

        // Validate essential configuration
        if (trim($merchantId) === '') {
            throw ValidationException::required('merchantId');
        }

        if (trim($apiKey) === '') {
            throw ValidationException::required('apiKey');
        }

        if (trim($baseUrl) === '') {
            throw ValidationException::required('baseUrl');
        }

        $this->http = new HttpClient($baseUrl, $apiKey, $merchantId);
    }

    /**
     * Create a new payment through the Easy Payment Gateway.
     *
     * Sends a payment creation request and returns a Payment model
     * with the transaction details, including a payment URL for
     * redirecting the customer to complete the checkout.
     *
     * @param float|int             $amount        Payment amount (must be positive)
     * @param string                $method        Payment method (e.g., 'card', 'bank_transfer')
     * @param array<string, mixed>  $customerData  Customer information with the following keys:
     *   - slug          (string)  Required. A unique identifier for the payment
     *   - customerName  (string)  Required. Customer's full name
     *   - customerEmail (string)  Required. Customer's email address
     *   - customerPhone (string)  Required. Customer's phone number
     * @return Payment A Payment model with the created payment details
     *
     * @throws ValidationException If any required parameter is missing or invalid
     * @throws ApiException        If the API request fails
     */
    public function createPayment(float|int $amount, string $method, array $customerData): Payment
    {
        // Validate amount
        if ($amount <= 0) {
            throw ValidationException::invalid('amount', 'must be a positive number');
        }

        // Validate method
        if (trim($method) === '') {
            throw ValidationException::required('method');
        }

        // Validate customer data
        $slug = $customerData['slug'] ?? '';
        $customerName = $customerData['customerName'] ?? '';
        $customerEmail = $customerData['customerEmail'] ?? '';
        $customerPhone = $customerData['customerPhone'] ?? '';

        if (trim($slug) === '') {
            throw ValidationException::required('slug');
        }

        if (trim($customerName) === '') {
            throw ValidationException::required('customerName');
        }

        if (trim($customerEmail) === '') {
            throw ValidationException::required('customerEmail');
        }

        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::invalid('customerEmail', 'must be a valid email address');
        }

        if (trim($customerPhone) === '') {
            throw ValidationException::required('customerPhone');
        }

        // Build the API request payload
        $payload = [
            'slug' => $slug,
            'amount' => $amount,
            'method' => $method,
            'customerName' => $customerName,
            'customerEmail' => $customerEmail,
            'customerPhone' => $customerPhone,
        ];

        $response = $this->http->post('/api/pay/create', $payload);

        return new Payment($response);
    }

    /**
     * Verify the status of a payment by its transaction ID.
     *
     * Queries the gateway for the current status and details
     * of a previously created payment.
     *
     * @param string $trxId The transaction ID to verify
     * @return Verification A Verification model with the payment status details
     *
     * @throws ValidationException If the transaction ID is empty
     * @throws ApiException        If the API request fails
     */
    public function verifyPayment(string $trxId): Verification
    {
        if (trim($trxId) === '') {
            throw ValidationException::required('trxId');
        }

        $response = $this->http->get('/api/pay/verify/' . urlencode($trxId));

        return new Verification($response);
    }

    /**
     * Refund a completed payment by its transaction ID.
     *
     * Initiates a refund request for a previously completed payment.
     * The refund amount and processing time depend on the gateway's
     * and payment method's policies.
     *
     * @param string $trxId The transaction ID to refund
     * @return array<string, mixed> The API response containing refund details
     *
     * @throws ValidationException If the transaction ID is empty
     * @throws ApiException        If the API request fails
     */
    public function refundPayment(string $trxId): array
    {
        if (trim($trxId) === '') {
            throw ValidationException::required('trxId');
        }

        return $this->http->post('/api/pay/refund', ['trxId' => $trxId]);
    }

    /**
     * Validate and process an incoming webhook (IPN) payload.
     *
     * Verifies the HMAC-SHA256 signature of the webhook payload to
     * ensure authenticity, then returns the decoded data if valid.
     * This method should be called in your webhook endpoint handler.
     *
     * The signature is computed as:
     *   HMAC-SHA256(json_encode($payload), $webhookSecret)
     *
     * @param array<string, mixed> $payload   The decoded JSON payload from the request body
     * @param string|null          $signature The signature from the X-EasyPayment-Signature header
     * @return array<string, mixed> The verified webhook payload data
     *
     * @throws WebhookException If signature verification fails or webhook secret is not configured
     */
    public function handleWebhook(array $payload, ?string $signature = null): array
    {
        // Ensure webhook secret is configured
        if (trim($this->webhookSecret) === '') {
            throw WebhookException::secretNotConfigured();
        }

        // Ensure the signature is present
        if ($signature === null || trim($signature) === '') {
            throw WebhookException::missingSignature();
        }

        // Compute the expected HMAC signature from the payload
        $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($payloadJson === false) {
            throw WebhookException::invalidPayload('Failed to encode payload for signature verification.');
        }

        $computedSignature = hash_hmac('sha256', $payloadJson, $this->webhookSecret);

        // Use hash_equals for timing-safe comparison to prevent timing attacks
        if (!hash_equals($computedSignature, $signature)) {
            throw WebhookException::invalidSignature();
        }

        return $payload;
    }

    /**
     * Get the HTTP client instance (useful for testing or custom requests).
     *
     * @return HttpClient
     */
    public function getHttpClient(): HttpClient
    {
        return $this->http;
    }

    /**
     * Set a custom HTTP client instance (useful for testing with mocks).
     *
     * @param HttpClient $http The custom HTTP client
     * @return self
     */
    public function setHttpClient(HttpClient $http): self
    {
        $this->http = $http;
        return $this;
    }
}
