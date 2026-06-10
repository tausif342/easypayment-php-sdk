<?php

declare(strict_types=1);

namespace EasyPayment\Exceptions;

/**
 * Validation Exception
 *
 * Thrown when input validation fails before an API request is made.
 * This indicates a client-side error — the caller provided invalid
 * or missing parameters.
 */
class ValidationException extends \InvalidArgumentException
{
    /**
     * The name of the field that failed validation.
     */
    protected string $field;

    /**
     * Create a new ValidationException instance.
     *
     * @param string $field   The name of the invalid field
     * @param string $message A descriptive error message
     * @param int    $code    Error code (default: 0)
     */
    public function __construct(string $field, string $message, int $code = 0)
    {
        parent::__construct($message, $code);
        $this->field = $field;
    }

    /**
     * Get the name of the field that failed validation.
     *
     * @return string
     */
    public function getField(): string
    {
        return $this->field;
    }

    /**
     * Create a ValidationException for a required (empty) field.
     *
     * @param string $field The field name
     * @return self
     */
    public static function required(string $field): self
    {
        return new self($field, sprintf('The "%s" parameter is required and must not be empty.', $field));
    }

    /**
     * Create a ValidationException for an invalid field value.
     *
     * @param string $field The field name
     * @param string $reason A description of why the value is invalid
     * @return self
     */
    public static function invalid(string $field, string $reason): self
    {
        return new self($field, sprintf('The "%s" parameter is invalid: %s', $field, $reason));
    }
}
