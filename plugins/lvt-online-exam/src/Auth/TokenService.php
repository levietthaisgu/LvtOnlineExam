<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

/**
 * Opaque attempt tokens for guest students.
 */
final class TokenService
{
    public function generateRawToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public function equalsHash(string $rawToken, string $storedHash): bool
    {
        return hash_equals($storedHash, $this->hash($rawToken));
    }
}
