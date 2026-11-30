<?php

namespace Arqan\AiKit\Exceptions;

use RuntimeException;

/**
 * Messages never include the API key or the provider's response body, and the
 * HTTP exception is not chained, so this is safe to log.
 */
class ProviderException extends RuntimeException
{
    public static function missingKey(string $provider, string $variable): self
    {
        return new self("{$provider} has no API key. Set {$variable} in your .env file, or use AI_KIT_DRIVER=fake.");
    }

    public static function unreachable(string $provider): self
    {
        return new self("{$provider} could not be reached, or did not answer in time.");
    }

    public static function failed(string $provider, int $status): self
    {
        $reason = match (true) {
            $status === 401, $status === 403 => 'rejected the API key',
            $status === 429 => 'is rate limiting requests, try again later',
            $status >= 500 => 'is having problems, try again later',
            default => 'rejected the request',
        };

        return new self("{$provider} {$reason} (HTTP {$status}).", $status);
    }

    public static function unexpectedResponse(string $provider, string $detail): self
    {
        return new self("{$provider} returned an unexpected response: {$detail}.");
    }
}
