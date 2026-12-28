<?php

namespace App\Gateway;

use Closure;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Gateway\Gemini\GeminiGateway;
use Throwable;

/** Gemini gateway for chat requests with SDK-internal retries disabled. */
class ChatGeminiGateway extends GeminiGateway
{
    protected function withErrorHandling(string $providerName, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (ConnectionException $exception) {
            throw ProviderConnectionException::forProvider($providerName, (int) $exception->getCode(), $exception);
        } catch (RequestException $exception) {
            $exception = $this->withBufferedBody($exception);
            $status = $exception->response?->status();

            if ($exception->response !== null && $this->isInvalidApiKey($exception)) {
                throw new InvalidApiKeyException($providerName, $exception->response, $exception->truncateExceptionsAt);
            }

            if ($exception->response !== null && $this->isQuotaOrBillingFailure($exception)) {
                throw InsufficientCreditsException::forProvider($providerName, (int) $exception->getCode(), $exception);
            }

            if ($status === 429) {
                throw RateLimitedException::forProvider($providerName, (int) $exception->getCode(), $exception);
            }

            if (in_array($status, [500, 502, 503, 504, 520, 522, 524], true)) {
                throw ProviderOverloadedException::forProvider($providerName, (int) $exception->getCode(), $exception);
            }

            throw $exception;
        }
    }

    private function isQuotaOrBillingFailure(RequestException $exception): bool
    {
        $response = $exception->response;
        if ($response === null || ! in_array($response->status(), [402, 403, 429], true)) {
            return false;
        }

        if ($response->status() === 402) {
            return true;
        }

        $payload = $response->json();
        $error = is_array($payload) && isset($payload[0]['error'])
            ? $payload[0]['error']
            : (is_array($payload) ? ($payload['error'] ?? $payload) : []);
        if (! is_array($error)) {
            return false;
        }

        $details = is_array($error['details'] ?? null) ? $error['details'] : [];
        $metadata = [];
        foreach ($details as $detail) {
            if (is_array($detail)) {
                $metadata[] = implode(' ', array_map(
                    static fn ($value): string => is_scalar($value) ? (string) $value : '',
                    array_intersect_key($detail, array_flip(['reason', 'domain', 'type', 'code', 'message'])),
                ));
            }
        }

        $diagnostic = strtolower(implode(' ', array_filter([
            $error['status'] ?? null,
            $error['code'] ?? null,
            $error['type'] ?? null,
            $error['message'] ?? null,
            ...$metadata,
        ], static fn ($value): bool => is_scalar($value) && (string) $value !== '')));

        // These include SDK-recognized quota / spend-limit codes.
        foreach ([
            'quota', 'billing', 'credit', 'spend_limit',
            'usage_limit', 'insufficient_quota', 'account_disabled',
        ] as $marker) {
            if (str_contains($diagnostic, $marker)) {
                return true;
            }
        }

        // Google also uses RESOURCE_EXHAUSTED for quota errors. A structured,
        // explicit rate-limit reason is still retryable; otherwise fail closed.
        foreach (['rate_limit', 'rate limit', 'too_many_requests', 'too many requests'] as $marker) {
            if (str_contains($diagnostic, $marker)) {
                return false;
            }
        }

        return str_contains($diagnostic, 'resource_exhausted');
    }
}
