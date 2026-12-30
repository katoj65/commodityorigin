<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/** Collects aggregate timings for one synchronous AI chat request. */
class AiChatPerformanceMetrics
{
    private bool $active = false;

    private string $requestId = '';

    private int $startedAt = 0;

    private array $stages = [];

    private int $databaseQueries = 0;

    private float $databaseMilliseconds = 0.0;

    private int $providerSteps = 0;

    private int $providerAttempts = 0;

    private float $providerMilliseconds = 0.0;

    private int $toolCalls = 0;

    private float $toolMilliseconds = 0.0;

    private int $retryCount = 0;

    private float $retryWaitMilliseconds = 0.0;

    private ?float $firstTokenMilliseconds = null;

    private array $counts = [];

    public function start(string $requestId): void
    {
        $this->active = true;
        $this->requestId = $requestId;
        $this->startedAt = hrtime(true);
        $this->stages = [];
        $this->databaseQueries = 0;
        $this->databaseMilliseconds = 0.0;
        $this->providerSteps = 0;
        $this->providerAttempts = 0;
        $this->providerMilliseconds = 0.0;
        $this->toolCalls = 0;
        $this->toolMilliseconds = 0.0;
        $this->retryCount = 0;
        $this->retryWaitMilliseconds = 0.0;
        $this->firstTokenMilliseconds = null;
        $this->counts = [];
    }

    public function active(): bool
    {
        return $this->active;
    }

    public function measure(string $stage, callable $callback): mixed
    {
        if (! $this->active) {
            return $callback();
        }

        $startedAt = hrtime(true);
        try {
            return $callback();
        } finally {
            $this->recordStage($stage, (hrtime(true) - $startedAt) / 1e6);
        }
    }

    public function recordStage(string $stage, float $milliseconds): void
    {
        if ($this->active) {
            $this->stages[$stage] = ($this->stages[$stage] ?? 0.0) + max(0, $milliseconds);
        }
    }

    public function recordCount(string $name, int $count): void
    {
        if ($this->active) {
            $this->counts[$name] = max(0, $count);
        }
    }

    public function recordDatabaseQuery(float $milliseconds): void
    {
        if ($this->active) {
            $this->databaseQueries++;
            $this->databaseMilliseconds += max(0, $milliseconds);
        }
    }

    public function recordProviderStep(float $milliseconds): void
    {
        if ($this->active) {
            $this->providerSteps++;
            $this->providerMilliseconds += max(0, $milliseconds);
        }
    }

    public function recordProviderAttempt(): void
    {
        if ($this->active) {
            $this->providerAttempts++;
        }
    }

    public function recordToolCall(float $milliseconds): void
    {
        if ($this->active) {
            $this->toolCalls++;
            $this->toolMilliseconds += max(0, $milliseconds);
        }
    }

    public function recordRetry(int $delayMilliseconds): void
    {
        if ($this->active) {
            $this->retryCount++;
            $this->retryWaitMilliseconds += max(0, $delayMilliseconds);
        }
    }

    public function recordFirstToken(): void
    {
        if ($this->active && $this->firstTokenMilliseconds === null) {
            $this->firstTokenMilliseconds = (hrtime(true) - $this->startedAt) / 1e6;
        }
    }

    public function finish(string $outcome): void
    {
        if (! $this->active) {
            return;
        }

        $context = [
            'request_id' => $this->requestId,
            'outcome' => $outcome,
            'total_ms' => round((hrtime(true) - $this->startedAt) / 1e6, 2),
            'provider_steps' => $this->providerSteps,
            'agent_attempts' => $this->providerAttempts,
            'provider_ms' => round($this->providerMilliseconds, 2),
            'tool_calls' => $this->toolCalls,
            'tool_ms' => round($this->toolMilliseconds, 2),
            'retry_count' => $this->retryCount,
            'retry_wait_ms' => round($this->retryWaitMilliseconds, 2),
            'database_query_count' => $this->databaseQueries,
            'database_ms' => round($this->databaseMilliseconds, 2),
            'stages_ms' => collect($this->stages)->map(fn (float $milliseconds): float => round($milliseconds, 2))->all(),
            'counts' => $this->counts,
        ];

        if ($this->firstTokenMilliseconds !== null) {
            $context['first_token_ms'] = round($this->firstTokenMilliseconds, 2);
        }

        Log::info('AI chat performance.', $context);
        $this->active = false;
    }
}
