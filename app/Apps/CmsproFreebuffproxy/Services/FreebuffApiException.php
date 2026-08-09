<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use RuntimeException;

class FreebuffApiException extends RuntimeException
{
    protected bool $connectionError = false;

    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $responseBody = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function markAsConnectionError(): self
    {
        $this->connectionError = true;
        return $this;
    }

    public function isConnectionError(): bool
    {
        return $this->connectionError;
    }

    public function isQuotaExhausted(): bool
    {
        if ($this->statusCode === 402) {
            return true;
        }
        if (!in_array($this->statusCode, [403, 429], true)) {
            return false;
        }
        $body = strtolower($this->responseBody ?? '');
        $keywords = ['quota', 'exhausted', 'limit', 'insufficient', 'usage limit', 'rate limit', 'credit', 'out of credits'];
        foreach ($keywords as $keyword) {
            if (str_contains($body, $keyword)) {
                return true;
            }
        }
        return false;
    }

    public function isSlotTaken(): bool
    {
        $body = strtolower($this->responseBody ?? '');
        return str_contains($body, 'premium_slot_taken')
            || str_contains($body, 'session_limit_reached')
            || str_contains($body, 'limited to one tab')
            || str_contains($body, 'another tab');
    }

    public function isAuthError(): bool
    {
        return $this->statusCode === 401;
    }

    public function isServerError(): bool
    {
        return $this->statusCode >= 500;
    }
}
