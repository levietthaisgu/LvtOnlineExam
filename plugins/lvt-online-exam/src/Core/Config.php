<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Core;

/**
 * Plugin configuration helpers.
 */
final class Config
{
    public static function restNamespace(): string
    {
        return 'loe/v1';
    }

    public static function dbVersion(): int
    {
        return (int) LOE_DB_VERSION;
    }

    /**
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        $defaults = array(
            'keep_data_on_uninstall' => false,
            'public_library_manual_moderation' => true,
        );
        $stored = get_option('loe_settings', array());
        if (!is_array($stored)) {
            $stored = array();
        }

        return array_merge($defaults, $stored);
    }
}
