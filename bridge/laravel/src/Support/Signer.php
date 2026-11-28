<?php

declare(strict_types=1);

namespace RastEditor\Bridge\Support;

final class Signer
{
    /**
     * Build the signature expected by RastEditor_Bridge::authorize().
     *
     * Payload: METHOD \n ROUTE \n TIMESTAMP \n sha256(body)
     */
    public static function signature(
        string $method,
        string $route,
        string $body,
        int $timestamp,
        string $secret
    ): string {
        $payload = implode("\n", [
            strtoupper($method),
            $route,
            (string) $timestamp,
            hash('sha256', $body),
        ]);

        return hash_hmac('sha256', $payload, $secret);
    }
}
