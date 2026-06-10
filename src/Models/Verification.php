<?php

declare(strict_types=1);

namespace EasyPayment\Models;

/**
 * Verification Response Model
 *
 * Represents the response returned when verifying a payment's status
 * through the Easy Payment Gateway. Provides typed getter methods
 * for all standard verification response fields.
 */
class Verification
{
    /**
     * The transaction ID that was verified.
     */
    protected string $trxId;

    /**
     * The current status of the payment.
     */
    protected string $status;

    /**
     * The payment amount.
     */
    protected float $amount;

    /**
     * The payment method used.
     */
    protected string $method;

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
     * The date and time the payment was completed (ISO 8601 string).
     */
    protected string $completedAt;

    /**
     * The raw API response data for any additional fields.
     *
     * @var array<string, mixed>
     */
    protected array $rawData;

    /**
     * Create a new Verification model from an API response array.
     *
     * @param array<string, mixed> $data The API response data
     */
    public function __construct(array $data)
    {
        $this->trxId = (string) ($data['trxId'] ?? '');
        $this->status = (string) ($data['status'] ?? 'unknown');
        $this->amount = (float) ($data['amount'] ?? 0.0);
        $this->method = (string) ($data['method'] ?? '');
        $this->customerName = (string) ($data['customerName'] ?? '');
        $this->customerEmail = (string) ($data['customerEmail'] ?? '');
        $this->customerPhone = (string) ($data['customerPhone'] ?? '');
        $this->completedAt = (string) ($data['completedAt'] ?? '');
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
     * Get the date and time the payment was completed.
     *
     * @return string ISO 8601 datetime string, or empty string if not completed
     */
    public function getCompletedAt(): string
    {
        return $this->completedAt;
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
     * Check if the payment has been completed successfully.
     *
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if the payment is still pending.
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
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
     * Check if the payment has been refunded.
     *
     * @return bool
     */
    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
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
            'customerName' => $this->customerName,
            'customerEmail' => $this->customerEmail,
            'customerPhone' => $this->customerPhone,
            'completedAt' => $this->completedAt,
        ];
    }
}
