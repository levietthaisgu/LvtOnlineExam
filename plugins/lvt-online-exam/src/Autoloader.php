<?php

declare(strict_types=1);

namespace LVT\OnlineExam;

/**
 * Simple PSR-4-style autoloader without Composer.
 */
final class Autoloader
{
    private const PREFIX = 'LVT\\OnlineExam\\';

    public static function register(): void
    {
        spl_autoload_register(array(self::class, 'load'));
    }

    public static function load(string $class): void
    {
        if (!str_starts_with($class, self::PREFIX)) {
            return;
        }

        $relative = substr($class, strlen(self::PREFIX));
        $path = LOE_PLUGIN_DIR . 'src/' . str_replace('\\', '/', $relative) . '.php';

        if (is_readable($path)) {
            require_once $path;
        }
    }
}
