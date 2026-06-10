<?php

declare(strict_types=1);

namespace EasyPayment\Models;

/**
 * Payment Response Model
 *
 * Represents the response returned after creating a payment through
 * the Easy Payment Gateway. Provides typed getter methods for all
 * standard payment response fields.
 */
class Payment
{
    /**
     * The unique transaction ID assigned by the gateway.
     */
    protected string $trxId;

    /**
     * The current status of the payment (e.g., 'pending', 'completed', 'failed').
     */
    protected string $status;

    /**
     * The payment amount.
     */
    protected float $amount;

    /**
     * The payment method used (e.g., 'card', 'bank_transfer').
     */
    protected string $method;

    /**
     * The checkout/payment URL where the customer can complete the payment.
     */
    protected string $paymentUrl;

    /**
     * The customer's name.
     */
    protected string $customerName;

    /**
     * The customer's email address.
     */
    protected string $customerEmail;

    /**
     * The customer's phone number.
     */
    protected string $customerPhone;

    /**
     * The payment slug provided during creation.
     */
    protected string $slug;

    /**
     * The raw API response data for any additional fields.
     *
     * @var array<string, mixed>
     */
    protected array $rawData;

    /**
     * Create a new Payment model from an API response array.
     *
     * @param array<string, mixed> $data The API response data
     */
    public function __construct(array $data)
    {
        $this->trxId = (string) ($data['trxId'] ?? '');
        $this->status = (string) ($data['status'] ?? 'pending');
        $this->amount = (float) ($data['amount'] ?? 0.0);
        $this->method = (string) ($data['method'] ?? '');
        $this->paymentUrl = (string) ($data['paymentUrl'] ?? '');
        $this->customerName = (string) ($data['customerName'] ?? '');
        $this->customerEmail = (string) ($data['customerEmail'] ?? '');
        $this->customerPhone = (string) ($data['customerPhone'] ?? '');
        $this->slug = (string) ($data['slug'] ?? '');
        $this->rawData = $data;
    }

    /**
     * Get the transaction ID.
     *
     * @return string
     */
    public function getTrxId(): string
    {
        return $this->trxId;
    }

    /**
     * Get the payment status.
     *
     * @return string
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Get the payment amount.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return $this->amount;
    }

    /**
     * Get the payment method.
     *
     * @return string
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * Get the payment/checkout URL.
     *
     * @return string
     */
    public function getPaymentUrl(): string
    {
        return $this->paymentUrl;
    }

    /**
     * Get the customer's name.
     *
     * @return string
     */
    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    /**
     * Get the customer's email address.
     *
     * @return string
     */
    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    /**
     * Get the customer's phone number.
     *
     * @return string
     */
    public function getCustomerPhone(): string
    {
        return $this->customerPhone;
    }

    /**
     * Get the payment slug.
     *
     * @return string
     */
    public function getSlug(): string
    {
        return $this->slug;
    }

    /**
     * Get the raw API response data.
     *
     * @return array<string, mixed>
     */
    public function getRawData(): array
    {
        return $this->rawData;
    }

    /**
     * Check if the payment is in a pending state.
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if the payment has been completed successfully.
     *
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if the payment has failed.
     *
     * @return bool
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Convert the model to an associative array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'trxId' => $this->trxId,
            'status' => $this->status,
            'amount' => $this->amount,
            'method' => $this->method,
            'paymentUrl' => $this->paymentUrl,
            'customerName' => $this->customerName,
            'customerEmail' => $this->customerEmail,
            'customerPhone' => $this->customerPhone,
            'slug' => $this->slug,
        ];
    }
}
