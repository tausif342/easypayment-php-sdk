<?php

declare(strict_types=1);

namespace EasyPayment\Exceptions;

/**
 * Webhook Exception
 *
 * Thrown when webhook (IPN) signature verification fails, the webhook
 * secret is not configured, or the webhook payload is malformed.
 * This helps distinguish webhook-specific errors from general API errors.
 */
class WebhookException extends \RuntimeException
{
    /**
     * Create a new WebhookException instance.
     *
     * @param string          $message  The error message
     * @param int             $code     Error code (default: 0)
     * @param \Throwable|null $previous Previous exception for chaining
     */
    public function __construct(string $message, int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create a WebhookException for signature verification failure.
     *
     * @return self
     */
    public static function invalidSignature(): self
    {
        return new self(
            'Webhook signature verification failed. The payload may have been tampered with or the webhook secret is incorrect.'
        );
    }

    /**
     * Create a WebhookException for a missing signature header.
     *
     * @return self
     */
    public static function missingSignature(): self
    {
        return new self(
            'Webhook signature is missing from the request headers. Ensure the "X-EasyPayment-Signature" header is included.'
        );
    }

    /**
     * Create a WebhookException for an unconfigured webhook secret.
     *
     * @return self
     */
    public static function secretNotConfigured(): self
    {
        return new self(
            'Webhook secret is not configured. Provide the webhookSecret parameter when initializing the client.'
        );
    }

    /**
     * Create a WebhookException for an invalid or malformed payload.
     *
     * @param string $reason Description of the payload issue
     * @return self
     */
    public static function invalidPayload(string $reason): self
    {
        return new self(sprintf('Invalid webhook payload: %s', $reason));
    }
}
