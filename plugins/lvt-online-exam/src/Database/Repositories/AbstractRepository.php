<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Permissions\OwnershipGuard;

/**
 * Base repository — ownership-aware helpers for later modules.
 */
abstract class AbstractRepository
{
    protected Connection $db;

    protected OwnershipGuard $ownership;

    public function __construct(?Connection $db = null, ?OwnershipGuard $ownership = null)
    {
        $this->db = $db ?? new Connection();
        $this->ownership = $ownership ?? new OwnershipGuard($this->db);
    }

    abstract protected function tableKey(): string;

    protected function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
