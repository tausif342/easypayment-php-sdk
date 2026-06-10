<?php

declare(strict_types=1);

namespace EasyPayment\Http;

use EasyPayment\Exceptions\ApiException;

/**
 * HTTP Client Wrapper
 *
 * A lightweight HTTP client built on PHP's cURL extension. Handles all
 * communication with the Easy Payment Gateway API, including request
 * building, header management, and response parsing.
 */
class HttpClient
{
    /**
     * The base URL for all API requests.
     */
    protected string $baseUrl;

    /**
     * Default headers included in every request.
     *
     * @var array<string, string>
     */
    protected array $defaultHeaders;

    /**
     * Request timeout in seconds.
     */
    protected int $timeout;

    /**
     * Connection timeout in seconds.
     */
    protected int $connectTimeout;

    /**
     * Create a new HttpClient instance.
     *
     * @param string               $baseUrl        The API base URL
     * @param string               $apiKey         API key for authentication
     * @param string               $merchantId     Merchant identifier
     * @param int                   $timeout        Request timeout in seconds (default: 30)
     * @param int                   $connectTimeout Connection timeout in seconds (default: 10)
     */
    public function __construct(
        string $baseUrl,
        string $apiKey,
        string $merchantId,
        int $timeout = 30,
        int $connectTimeout = 10
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;

        $this->defaultHeaders = [
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Merchant-ID' => $merchantId,
        ];
    }

    /**
     * Send a GET request to the specified URI.
     *
     * @param string $uri The API endpoint URI (appended to base URL)
     * @return array<string, mixed> The decoded JSON response
     *
     * @throws ApiException If the request fails or returns an error
     */
    public function get(string $uri): array
    {
        return $this->request('GET', $uri);
    }

    /**
     * Send a POST request with a JSON body to the specified URI.
     *
     * @param string               $uri     The API endpoint URI
     * @param array<string, mixed> $payload The request body data
     * @return array<string, mixed> The decoded JSON response
     *
     * @throws ApiException If the request fails or returns an error
     */
    public function post(string $uri, array $payload = []): array
    {
        return $this->request('POST', $uri, $payload);
    }

    /**
     * Execute an HTTP request using cURL.
     *
     * @param string                    $method  HTTP method (GET, POST, PUT, DELETE, etc.)
     * @param string                    $uri     API endpoint URI
     * @param array<string, mixed>|null $payload Optional request body for POST/PUT requests
     * @return array<string, mixed> Decoded JSON response body
     *
     * @throws ApiException If cURL fails, returns a non-200 status, or JSON is invalid
     */
    protected function request(string $method, string $uri, ?array $payload = null): array
    {
        $url = $this->baseUrl . $uri;

        $ch = curl_init();

        if ($ch === false) {
            throw new ApiException('Failed to initialize cURL session.');
        }

        try {
            // Set basic cURL options
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_MAXREDIRS => 5,
            ]);

            // Build headers array (cURL requires indexed array of "Header: Value" strings)
            $headers = [];
            foreach ($this->defaultHeaders as $key => $value) {
                $headers[] = $key . ': ' . $value;
            }
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            // Attach JSON body for methods that support it
            if ($payload !== null && in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
                $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if ($jsonBody === false) {
                    throw new ApiException('Failed to encode request payload to JSON.');
                }
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
            }

            // Execute the request
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            $errorNo = curl_errno($ch);

            if ($errorNo !== 0) {
                throw new ApiException(
                    sprintf('cURL error [%d]: %s', $errorNo, $error),
                    $errorNo
                );
            }

            if (!is_string($response)) {
                throw new ApiException('Unexpected cURL response: empty or invalid response body.');
            }

            // Decode the JSON response
            $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                throw new ApiException(
                    'Unexpected API response format. Expected a JSON object.',
                    $httpCode
                );
            }

            // Check for API-level errors (non-2xx status codes)
            if ($httpCode < 200 || $httpCode >= 300) {
                $errorMessage = $data['message'] ?? $data['error'] ?? 'Unknown API error';
                $errorCode = $data['code'] ?? $httpCode;

                throw new ApiException(
                    sprintf('API error [%s]: %s', $errorCode, $errorMessage),
                    (int) $errorCode
                );
            }

            return $data;
        } finally {
            curl_close($ch);
        }
    }
}
