<?php

declare(strict_types=1);

namespace EasyPayment\Tests;

use EasyPayment\Client;
use EasyPayment\Exceptions\ApiException;
use EasyPayment\Exceptions\ValidationException;
use EasyPayment\Exceptions\WebhookException;
use EasyPayment\Http\HttpClient;
use EasyPayment\Models\Payment;
use EasyPayment\Models\Verification;
use PHPUnit\Framework\TestCase;

/**
 * Client Test Suite
 *
 * Unit tests for the Easy Payment PHP SDK Client class.
 * Uses a mock HTTP client to isolate tests from actual API calls.
 */
class ClientTest extends TestCase
{
    /**
     * The EasyPayment Client instance under test.
     */
    protected Client $client;

    /**
     * Mock HTTP client for intercepting API requests.
     */
    protected MockHttpClient $mockHttp;

    /**
     * Set up test fixtures before each test method.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new Client(
            'test_merchant_123',
            'sk_test_api_key',
            'https://sandbox-api.easypayment.com',
            'wh_secret_abc123'
        );

        $this->mockHttp = new MockHttpClient();
        $this->client->setHttpClient($this->mockHttp);
    }

    // =========================================================================
    // Constructor Tests
    // =========================================================================

    public function testConstructorRequiresMerchantId(): void
    {
        $this->expectException(ValidationException::class);
        new Client('', 'sk_test_key', 'https://api.easypayment.com');
    }

    public function testConstructorRequiresApiKey(): void
    {
        $this->expectException(ValidationException::class);
        new Client('merchant_123', '', 'https://api.easypayment.com');
    }

    public function testConstructorRequiresBaseUrl(): void
    {
        $this->expectException(ValidationException::class);
        new Client('merchant_123', 'sk_test_key', '');
    }

    public function testConstructorSucceedsWithValidParams(): void
    {
        $client = new Client(
            'merchant_123',
            'sk_test_key',
            'https://api.easypayment.com',
            'wh_secret'
        );

        $this->assertInstanceOf(Client::class, $client);
    }

    // =========================================================================
    // createPayment() Tests
    // =========================================================================

    public function testCreatePaymentReturnsPaymentModel(): void
    {
        $this->mockHttp->setResponse([
            'trxId' => 'EP-TEST-001',
            'status' => 'pending',
            'amount' => 99.99,
            'method' => 'card',
            'paymentUrl' => 'https://sandbox-pay.easypayment.com/checkout/EP-TEST-001',
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
            'slug' => 'order-001',
        ]);

        $payment = $this->client->createPayment(99.99, 'card', [
            'slug' => 'order-001',
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
        ]);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals('EP-TEST-001', $payment->getTrxId());
        $this->assertEquals('pending', $payment->getStatus());
        $this->assertEquals(99.99, $payment->getAmount());
        $this->assertEquals('card', $payment->getMethod());
        $this->assertEquals('order-001', $payment->getSlug());
        $this->assertTrue($payment->isPending());
        $this->assertFalse($payment->isCompleted());
    }

    public function testCreatePaymentRejectsZeroAmount(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->createPayment(0, 'card', [
            'slug' => 'order-001',
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
        ]);
    }

    public function testCreatePaymentRejectsNegativeAmount(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->createPayment(-10.00, 'card', [
            'slug' => 'order-001',
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
        ]);
    }

    public function testCreatePaymentRejectsEmptyMethod(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->createPayment(99.99, '', [
            'slug' => 'order-001',
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
        ]);
    }

    public function testCreatePaymentRejectsMissingSlug(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->createPayment(99.99, 'card', [
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
        ]);
    }

    public function testCreatePaymentRejectsEmptyCustomerName(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->createPayment(99.99, 'card', [
            'slug' => 'order-001',
            'customerName' => '',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
        ]);
    }

    public function testCreatePaymentRejectsInvalidEmail(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->createPayment(99.99, 'card', [
            'slug' => 'order-001',
            'customerName' => 'John Doe',
            'customerEmail' => 'not-an-email',
            'customerPhone' => '+1234567890',
        ]);
    }

    public function testCreatePaymentRejectsEmptyPhone(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->createPayment(99.99, 'card', [
            'slug' => 'order-001',
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '',
        ]);
    }

    public function testCreatePaymentSendsCorrectPayload(): void
    {
        $this->mockHttp->setResponse([
            'trxId' => 'EP-TEST-002',
            'status' => 'pending',
            'amount' => 49.99,
            'method' => 'bank_transfer',
            'paymentUrl' => 'https://sandbox-pay.easypayment.com/checkout/EP-TEST-002',
            'customerName' => 'Jane Smith',
            'customerEmail' => 'jane@example.com',
            'customerPhone' => '+1987654321',
            'slug' => 'order-002',
        ]);

        $payment = $this->client->createPayment(49.99, 'bank_transfer', [
            'slug' => 'order-002',
            'customerName' => 'Jane Smith',
            'customerEmail' => 'jane@example.com',
            'customerPhone' => '+1987654321',
        ]);

        $lastRequest = $this->mockHttp->getLastRequest();

        $this->assertEquals('POST', $lastRequest['method']);
        $this->assertEquals('/api/pay/create', $lastRequest['uri']);
        $this->assertEquals(49.99, $lastRequest['payload']['amount']);
        $this->assertEquals('bank_transfer', $lastRequest['payload']['method']);
        $this->assertEquals('Jane Smith', $lastRequest['payload']['customerName']);
    }

    // =========================================================================
    // verifyPayment() Tests
    // =========================================================================

    public function testVerifyPaymentReturnsVerificationModel(): void
    {
        $this->mockHttp->setResponse([
            'trxId' => 'EP-TEST-001',
            'status' => 'completed',
            'amount' => 99.99,
            'method' => 'card',
            'customerName' => 'John Doe',
            'customerEmail' => 'john@example.com',
            'customerPhone' => '+1234567890',
            'completedAt' => '2024-01-15T10:30:00Z',
        ]);

        $verification = $this->client->verifyPayment('EP-TEST-001');

        $this->assertInstanceOf(Verification::class, $verification);
        $this->assertEquals('EP-TEST-001', $verification->getTrxId());
        $this->assertEquals('completed', $verification->getStatus());
        $this->assertEquals(99.99, $verification->getAmount());
        $this->assertEquals('2024-01-15T10:30:00Z', $verification->getCompletedAt());
        $this->assertTrue($verification->isCompleted());
        $this->assertFalse($verification->isPending());
        $this->assertFalse($verification->isFailed());
        $this->assertFalse($verification->isRefunded());
    }

    public function testVerifyPaymentRejectsEmptyTrxId(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->verifyPayment('');
    }

    public function testVerifyPaymentSendsCorrectRequest(): void
    {
        $this->mockHttp->setResponse([
            'trxId' => 'EP-VERIFY-123',
            'status' => 'pending',
            'amount' => 50.00,
            'method' => 'card',
        ]);

        $this->client->verifyPayment('EP-VERIFY-123');

        $lastRequest = $this->mockHttp->getLastRequest();

        $this->assertEquals('GET', $lastRequest['method']);
        $this->assertEquals('/api/pay/verify/EP-VERIFY-123', $lastRequest['uri']);
    }

    public function testVerifyPaymentHandlesRefundedStatus(): void
    {
        $this->mockHttp->setResponse([
            'trxId' => 'EP-REFUND-001',
            'status' => 'refunded',
            'amount' => 25.00,
            'method' => 'card',
        ]);

        $verification = $this->client->verifyPayment('EP-REFUND-001');

        $this->assertTrue($verification->isRefunded());
    }

    // =========================================================================
    // refundPayment() Tests
    // =========================================================================

    public function testRefundPaymentReturnsApiResponse(): void
    {
        $this->mockHttp->setResponse([
            'trxId' => 'EP-TEST-001',
            'status' => 'refunded',
            'refundAmount' => 99.99,
        ]);

        $response = $this->client->refundPayment('EP-TEST-001');

        $this->assertIsArray($response);
        $this->assertEquals('EP-TEST-001', $response['trxId']);
        $this->assertEquals('refunded', $response['status']);
    }

    public function testRefundPaymentRejectsEmptyTrxId(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->refundPayment('');
    }

    public function testRefundPaymentSendsCorrectPayload(): void
    {
        $this->mockHttp->setResponse([
            'trxId' => 'EP-REF-001',
            'status' => 'refunded',
        ]);

        $this->client->refundPayment('EP-REF-001');

        $lastRequest = $this->mockHttp->getLastRequest();

        $this->assertEquals('POST', $lastRequest['method']);
        $this->assertEquals('/api/pay/refund', $lastRequest['uri']);
        $this->assertEquals('EP-REF-001', $lastRequest['payload']['trxId']);
    }

    // =========================================================================
    // handleWebhook() Tests
    // =========================================================================

    public function testHandleWebhookReturnsVerifiedPayload(): void
    {
        $payload = [
            'trxId' => 'EP-WH-001',
            'status' => 'completed',
            'amount' => 99.99,
        ];

        $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', $payloadJson, 'wh_secret_abc123');

        $result = $this->client->handleWebhook($payload, $signature);

        $this->assertEquals($payload, $result);
    }

    public function testHandleWebhookRejectsInvalidSignature(): void
    {
        $this->expectException(WebhookException::class);

        $payload = ['trxId' => 'EP-WH-001', 'status' => 'completed'];
        $this->client->handleWebhook($payload, 'invalid_signature_value');
    }

    public function testHandleWebhookRejectsMissingSignature(): void
    {
        $this->expectException(WebhookException::class);

        $payload = ['trxId' => 'EP-WH-001', 'status' => 'completed'];
        $this->client->handleWebhook($payload, null);
    }

    public function testHandleWebhookRejectsEmptySignature(): void
    {
        $this->expectException(WebhookException::class);

        $payload = ['trxId' => 'EP-WH-001', 'status' => 'completed'];
        $this->client->handleWebhook($payload, '');
    }

    public function testHandleWebhookFailsWithoutSecret(): void
    {
        $this->expectException(WebhookException::class);

        $client = new Client(
            'merchant_123',
            'sk_test_key',
            'https://api.easypayment.com'
            // No webhook secret provided
        );

        $payload = ['trxId' => 'EP-WH-001', 'status' => 'completed'];
        $client->handleWebhook($payload, 'some_signature');
    }

    // =========================================================================
    // Model Tests
    // =========================================================================

    public function testPaymentModelToArray(): void
    {
        $payment = new Payment([
            'trxId' => 'EP-MODEL-001',
            'status' => 'pending',
            'amount' => 75.50,
            'method' => 'card',
            'paymentUrl' => 'https://pay.easypayment.com/EP-MODEL-001',
            'customerName' => 'Test User',
            'customerEmail' => 'test@example.com',
            'customerPhone' => '+1111111111',
            'slug' => 'test-slug',
        ]);

        $array = $payment->toArray();

        $this->assertEquals('EP-MODEL-001', $array['trxId']);
        $this->assertEquals('pending', $array['status']);
        $this->assertEquals(75.50, $array['amount']);
        $this->assertEquals('card', $array['method']);
    }

    public function testVerificationModelToArray(): void
    {
        $verification = new Verification([
            'trxId' => 'EP-VMODEL-001',
            'status' => 'completed',
            'amount' => 150.00,
            'method' => 'bank_transfer',
            'customerName' => 'Jane Doe',
            'customerEmail' => 'jane@example.com',
            'customerPhone' => '+2222222222',
            'completedAt' => '2024-06-01T12:00:00Z',
        ]);

        $array = $verification->toArray();

        $this->assertEquals('EP-VMODEL-001', $array['trxId']);
        $this->assertEquals('completed', $array['status']);
        $this->assertEquals(150.00, $array['amount']);
        $this->assertEquals('2024-06-01T12:00:00Z', $array['completedAt']);
    }

    public function testPaymentModelGetRawData(): void
    {
        $data = [
            'trxId' => 'EP-RAW-001',
            'status' => 'completed',
            'customField' => 'custom_value',
        ];

        $payment = new Payment($data);

        $this->assertEquals($data, $payment->getRawData());
    }

    public function testVerificationModelGetRawData(): void
    {
        $data = [
            'trxId' => 'EP-VRAW-001',
            'status' => 'completed',
            'extraInfo' => 'some_extra_data',
        ];

        $verification = new Verification($data);

        $this->assertEquals($data, $verification->getRawData());
    }

    // =========================================================================
    // Exception Tests
    // =========================================================================

    public function testValidationExceptionHasField(): void
    {
        $exception = ValidationException::required('amount');

        $this->assertEquals('amount', $exception->getField());
        $this->assertStringContainsString('amount', $exception->getMessage());
    }

    public function testValidationExceptionInvalid(): void
    {
        $exception = ValidationException::invalid('email', 'must be a valid address');

        $this->assertEquals('email', $exception->getField());
        $this->assertStringContainsString('must be a valid address', $exception->getMessage());
    }

    public function testApiExceptionFromResponse(): void
    {
        $exception = ApiException::fromResponse(404, 'Transaction not found');

        $this->assertEquals(404, $exception->getCode());
        $this->assertStringContainsString('404', $exception->getMessage());
        $this->assertStringContainsString('Transaction not found', $exception->getMessage());
    }

    public function testWebhookExceptionInvalidSignature(): void
    {
        $exception = WebhookException::invalidSignature();

        $this->assertInstanceOf(WebhookException::class, $exception);
        $this->assertStringContainsString('signature verification failed', $exception->getMessage());
    }

    public function testWebhookExceptionMissingSignature(): void
    {
        $exception = WebhookException::missingSignature();

        $this->assertInstanceOf(WebhookException::class, $exception);
        $this->assertStringContainsString('missing', $exception->getMessage());
    }

    public function testWebhookExceptionSecretNotConfigured(): void
    {
        $exception = WebhookException::secretNotConfigured();

        $this->assertInstanceOf(WebhookException::class, $exception);
        $this->assertStringContainsString('not configured', $exception->getMessage());
    }
}

/**
 * Mock HTTP Client for Testing
 *
 * Intercepts HTTP requests and returns pre-configured responses
 * without making actual network calls.
 */
class MockHttpClient extends HttpClient
{
    /**
     * The pre-configured response to return.
     *
     * @var array<string, mixed>
     */
    protected array $response = [];

    /**
     * The last request that was made.
     *
     * @var array{method: string, uri: string, payload: array<string, mixed>|null}
     */
    protected array $lastRequest = [];

    /**
     * Create the mock HTTP client with default placeholder values.
     */
    public function __construct()
    {
        // Skip parent constructor — we don't need real cURL setup
    }

    /**
     * Set the response to return for the next request.
     *
     * @param array<string, mixed> $response
     */
    public function setResponse(array $response): void
    {
        $this->response = $response;
    }

    /**
     * Get the last request that was made.
     *
     * @return array{method: string, uri: string, payload: array<string, mixed>|null}
     */
    public function getLastRequest(): array
    {
        return $this->lastRequest;
    }

    /**
     * Override the GET method to return a mock response.
     */
    public function get(string $uri): array
    {
        $this->lastRequest = [
            'method' => 'GET',
            'uri' => $uri,
            'payload' => null,
        ];

        return $this->response;
    }

    /**
     * Override the POST method to return a mock response.
     */
    public function post(string $uri, array $payload = []): array
    {
        $this->lastRequest = [
            'method' => 'POST',
            'uri' => $uri,
            'payload' => $payload,
        ];

        return $this->response;
    }
}
