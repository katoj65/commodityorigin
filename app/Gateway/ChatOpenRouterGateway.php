<?php

namespace App\Gateway;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Gateway\OpenRouter\OpenRouterGateway;

/** OpenRouter gateway for chat requests with SDK-internal retries disabled. */
class ChatOpenRouterGateway extends OpenRouterGateway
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

            if ($exception->response !== null && $this->isInsufficientCredits($exception)) {
                throw InsufficientCreditsException::forProvider($providerName, (int) $exception->getCode(), $exception);
            }

            if ($status === 429) {
                throw RateLimitedException::forProvider($providerName, (int) $exception->getCode(), $exception);
            }

            if ($status !== null && in_array($status, $this->overloadedStatusCodes(), true)) {
                throw ProviderOverloadedException::forProvider($providerName, (int) $exception->getCode(), $exception);
            }

            throw $exception;
        }
    }
}
