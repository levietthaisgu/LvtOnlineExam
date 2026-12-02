<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;

/**
 * Guest student session resolved from attempt token (no WP user).
 */
final class StudentSession
{
    public const HEADER = 'X_LOE_ATTEMPT_TOKEN';
    public const COOKIE = 'loe_attempt';

    private Connection $db;

    private TokenService $tokens;

    public function __construct(?Connection $db = null, ?TokenService $tokens = null)
    {
        $this->db = $db ?? new Connection();
        $this->tokens = $tokens ?? new TokenService();
    }

    public function rawTokenFromRequest(): ?string
    {
        $header = isset($_SERVER['HTTP_X_LOE_ATTEMPT_TOKEN'])
            ? sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_X_LOE_ATTEMPT_TOKEN']))
            : '';
        if ($header !== '') {
            return $header;
        }

        if (isset($_COOKIE[self::COOKIE])) {
            $cookie = sanitize_text_field(wp_unslash((string) $_COOKIE[self::COOKIE]));
            return $cookie !== '' ? $cookie : null;
        }

        return null;
    }

    public function findAttemptByRawToken(?string $rawToken = null): ?object
    {
        $rawToken = $rawToken ?? $this->rawTokenFromRequest();
        if ($rawToken === null || $rawToken === '') {
            return null;
        }

        $hash = $this->tokens->hash($rawToken);
        $table = TableNames::physical(TableNames::ATTEMPTS);

        return $this->db->getRow(
            "SELECT * FROM {$table} WHERE attempt_token_hash = %s LIMIT 1",
            $hash
        );
    }

    public function issueCookie(string $rawToken, int $expiresAt): void
    {
        if (headers_sent()) {
            return;
        }

        setcookie(
            self::COOKIE,
            $rawToken,
            array(
                'expires' => $expiresAt,
                'path' => COOKIEPATH ? COOKIEPATH : '/',
                'domain' => COOKIE_DOMAIN,
                'secure' => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            )
        );
    }
}
