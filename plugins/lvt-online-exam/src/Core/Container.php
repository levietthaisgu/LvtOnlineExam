<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Core;

/**
 * Minimal service container.
 */
final class Container
{
    /** @var array<string, callable|object> */
    private array $entries = array();

    public function set(string $id, callable|object $entry): void
    {
        $this->entries[$id] = $entry;
    }

    public function get(string $id): object
    {
        if (!isset($this->entries[$id])) {
            throw new \InvalidArgumentException(sprintf('Service "%s" is not registered.', $id));
        }

        $entry = $this->entries[$id];
        if (is_callable($entry) && !is_object($entry)) {
            $entry = $entry($this);
            $this->entries[$id] = $entry;
        }

        if (!is_object($entry)) {
            throw new \RuntimeException(sprintf('Service "%s" did not resolve to an object.', $id));
        }

        return $entry;
    }

    public function has(string $id): bool
    {
        return isset($this->entries[$id]);
    }
}
