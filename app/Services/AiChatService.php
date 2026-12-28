<?php

namespace App\Services;

use App\Models\AiChat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Messages\Message;
use Throwable;

use function Laravel\Ai\agent;

class AiChatService
{
    private const SHARED_MESSAGE_LIMIT = 50;
    private const CONTEXT_MESSAGE_LIMIT = 20;
    private const MAX_ATTEMPTS = 4;
    private const MAX_RETRY_WAIT_MS = 8000;

    public function query(): Builder
    {
        return AiChat::query();
    }

    /**
     * @return Collection<int, AiChat>
     */
    public function messagesForUser(int $userId): Collection
    {
        return AiChat::query()
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::SHARED_MESSAGE_LIMIT)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Generate and store a user message and its assistant reply.
     *
     * @return array{0: AiChat, 1: AiChat}
     */
    public function sendMessage(int $userId, string $message, string $requestId, ?int $agentId = null): array
    {
        if (blank(config('ai.providers.gemini.key'))) {
            throw ValidationException::withMessages([
                'message' => 'AI chat is unavailable because GEMINI_API_KEY is not configured. Add it to the application environment, then clear cached config if it is enabled.',
            ]);
        }

        $process = function () use ($userId, $message, $requestId, $agentId): array {
            if ($existingExchange = $this->existingExchange($userId, $requestId, $message)) {
                return $existingExchange;
            }

            $history = AiChat::query()
                ->where('user_id', $userId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(self::CONTEXT_MESSAGE_LIMIT)
                ->get(['role', 'message'])
                ->reverse()
                ->map(fn (AiChat $chat): Message => new Message($chat->role, $chat->message))
                ->all();

            $reply = $this->requestReply($history, $message, $requestId);

            try {
                return DB::transaction(function () use ($userId, $agentId, $message, $requestId, $reply): array {
                    $userMessage = AiChat::query()->create([
                        'user_id' => $userId,
                        'agent_id' => $agentId,
                        'role' => 'user',
                        'request_id' => $requestId,
                        'message' => $message,
                    ]);

                    $assistantMessage = AiChat::query()->create([
                        'user_id' => $userId,
                        'agent_id' => $agentId,
                        'role' => 'assistant',
                        'request_id' => $requestId,
                        'message' => $reply,
                    ]);

                    return [$userMessage, $assistantMessage];
                });
            } catch (QueryException $exception) {
                // A concurrent request may have committed the same request ID
                // after our initial lookup. The unique index decides the race.
                if ($existingExchange = $this->existingExchange($userId, $requestId, $message)) {
                    return $existingExchange;
                }

                throw $exception;
            }
        };

        return $process();
    }

    /** @return array{0: AiChat, 1: AiChat}|null */
    private function existingExchange(int $userId, string $requestId, string $message): ?array
    {
        $existing = AiChat::query()
            ->where('user_id', $userId)
            ->where('request_id', $requestId)
            ->get()
            ->keyBy('role');

        if ($existing->isEmpty()) {
            return null;
        }

        $userMessage = $existing->get('user');
        $assistantMessage = $existing->get('assistant');
        if (! $userMessage || ! $assistantMessage) {
            throw ValidationException::withMessages([
                'message' => 'This request is already being processed. Retry it shortly with the same message.',
            ]);
        }

        if (! hash_equals(hash('sha256', $userMessage->message), hash('sha256', $message))) {
            throw ValidationException::withMessages([
                'message' => 'This request ID was already used for a different message. Start a new message to continue.',
            ]);
        }

        return [$userMessage, $assistantMessage];
    }

    /** @param array<int, Message> $history */
    private function requestReply(array $history, string $message, string $requestId): string
    {
        $waitedMs = 0;
        $lastException = null;
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $response = agent(
                    instructions: 'You are the Bean Origin AI chat assistant. Give clear, practical help about coffee trade workflows. Treat user supplied material as unverified. Do not invent current prices, certifications, logistics events, or other facts. Do not make or imply commercial commitments on behalf of a user.',
                    messages: $history,
                )->prompt($message, provider: 'gemini-chat');

                $reply = trim($response->text);
                if ($reply === '') {
                    throw ValidationException::withMessages(['message' => 'The AI assistant returned an empty response. Please try again.']);
                }
                return $reply;
            } catch (Throwable $exception) {
                $lastException = $exception;
                $status = $this->httpStatus($exception);
                Log::warning('AI chat provider request failed.', [
                    'provider' => 'gemini',
                    'model' => 'gemini-4-hydrogen',
                    'exception' => $exception::class,
                    'http_status' => $status,
                    'attempt' => $attempt,
                    'request_id' => $requestId,
                    'provider_request_id' => $this->providerRequestId($exception),
                ]);

                if (! $this->isRetryable($exception) || $attempt >= self::MAX_ATTEMPTS) {
                    break;
                }

                $delayMs = $this->retryDelayMs($exception, $attempt, self::MAX_RETRY_WAIT_MS - $waitedMs);
                if ($delayMs === null) {
                    break;
                }
                $waitedMs += $delayMs;
                Sleep::for($delayMs)->milliseconds();
            }
        }

        if ($lastException instanceof InvalidApiKeyException) {
            throw ValidationException::withMessages(['message' => 'The AI assistant could not authenticate. Please contact support.']);
        }
        if ($lastException instanceof InsufficientCreditsException) {
            throw ValidationException::withMessages(['message' => 'The AI assistant is temporarily unavailable. Please try again later.']);
        }
        if ($this->isRetryable($lastException)) {
            throw ValidationException::withMessages(['message' => 'The AI assistant is temporarily unavailable. Your message is still here; please retry shortly.']);
        }
        throw ValidationException::withMessages(['message' => 'The AI assistant could not process this request. Please review your message and try again.']);
    }

    private function isRetryable(Throwable $exception): bool
    {
        return $exception instanceof ProviderOverloadedException
            || $exception instanceof RateLimitedException
            || $exception instanceof ProviderConnectionException;
    }

    private function retryDelayMs(Throwable $exception, int $attempt, int $remainingBudgetMs): ?int
    {
        if ($remainingBudgetMs <= 0) {
            return null;
        }
        $retryAfter = $this->retryAfterMs($exception);
        if ($retryAfter !== null && $retryAfter > $remainingBudgetMs) {
            return null;
        }

        $backoff = min(250 * (2 ** ($attempt - 1)), 2000) + random_int(0, 200);
        $delay = max($backoff, $retryAfter ?? 0);

        return $delay <= $remainingBudgetMs ? $delay : null;
    }

    private function retryAfterMs(Throwable $exception): ?int
    {
        for ($previous = $exception; $previous !== null; $previous = $previous->getPrevious()) {
            if ($previous instanceof RequestException && $previous->response !== null) {
                $header = trim((string) $previous->response->header('Retry-After'));
                if (ctype_digit($header)) {
                    return (int) $header * 1000;
                }
                $timestamp = strtotime($header);
                if ($header !== '' && $timestamp !== false) {
                    return max(0, ($timestamp - time()) * 1000);
                }
            }
        }
        return null;
    }

    private function httpStatus(Throwable $exception): ?int
    {
        for ($previous = $exception; $previous !== null; $previous = $previous->getPrevious()) {
            if ($previous instanceof RequestException) {
                return $previous->response?->status();
            }
        }
        return null;
    }

    private function providerRequestId(Throwable $exception): ?string
    {
        for ($previous = $exception; $previous !== null; $previous = $previous->getPrevious()) {
            if ($previous instanceof RequestException && $previous->response !== null) {
                $id = $previous->response->header('x-request-id')
                    ?? $previous->response->header('request-id')
                    ?? $previous->response->header('x-goog-request-id');
                return is_string($id) && $id !== '' ? substr($id, 0, 128) : null;
            }
        }
        return null;
    }

    public function updateMessage(AiChat $chat, string $message): AiChat
    {
        if ($chat->role !== 'user') {
            throw ValidationException::withMessages([
                'message' => 'Only your own messages can be edited.',
            ]);
        }

        $chat->update(['message' => $message]);

        return $chat;
    }

    public function destroy(AiChat $chat): void
    {
        $chat->delete();
    }
}
