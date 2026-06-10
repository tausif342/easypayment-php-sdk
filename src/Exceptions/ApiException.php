<?php

declare(strict_types=1);

namespace EasyPayment\Exceptions;

/**
 * API Exception
 *
 * Thrown when the Easy Payment Gateway API returns an error response,
 * or when a network/transport-level failure occurs during the request.
 * Contains the HTTP status code and error message from the API.
 */
class ApiException extends \RuntimeException
{
    /**
     * Create a new ApiException instance.
     *
     * @param string          $message  The error message
     * @param int             $code     The error code (typically HTTP status code)
     * @param \Throwable|null $previous Previous exception for chaining
     */
    public function __construct(string $message, int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create an ApiException from an HTTP error response.
     *
     * @param int    $statusCode The HTTP status code
     * @param string $message    The error message from the API
     * @return self
     */
    public static function fromResponse(int $statusCode, string $message): self
    {
        return new self(
            sprintf('API request failed with status %d: %s', $statusCode, $message),
            $statusCode
        );
    }

    /**
     * Create an ApiException for a network/connection error.
     *
     * @param string $message The connection error message
     * @return self
     */
    public static function connectionError(string $message): self
    {
        return new self(sprintf('Connection error: %s', $message));
    }
}
