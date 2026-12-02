<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Core;

interface Registerable
{
    public function register(): void;
}

/**
 * Collects and boots registerable services.
 */
final class Hooks
{
    /** @var list<Registerable> */
    private array $services = array();

    public function register(Registerable $service): void
    {
        $this->services[] = $service;
    }

    public function boot(): void
    {
        foreach ($this->services as $service) {
            $service->register();
        }
    }
}
