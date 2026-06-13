<?php

namespace Test\Lucinda\Migration;

use Lucinda\Migration\Status;

class MockCache implements \Lucinda\Migration\Cache
{
    private $db=[];
    private bool $exists;
    private bool $created = false;
    private bool $failRead = false;
    private bool $failAdd = false;
    private bool $failRemove = false;

    public function __construct(bool $exists = true)
    {
        $this->exists = $exists;
    }

    public function wasCreated(): bool
    {
        return $this->created;
    }

    public function failNextAdd(): void
    {
        $this->failAdd = true;
    }

    public function failNextRead(): void
    {
        $this->failRead = true;
    }

    public function failNextRemove(): void
    {
        $this->failRemove = true;
    }

    public function exists(): bool
    {
        return $this->exists;
    }

    public function create(): void
    {
        $this->db = [];
        $this->exists = true;
        $this->created = true;
    }

    public function add(string $className, Status $statusCode): void
    {
        if ($this->failAdd) {
            $this->failAdd = false;
            throw new \RuntimeException("Cache add failed");
        }
        $this->db[$className] = $statusCode;
    }

    public function read(): array
    {
        if ($this->failRead) {
            $this->failRead = false;
            throw new \RuntimeException("Cache read failed");
        }
        return $this->db;
    }

    public function remove(string $className): void
    {
        if ($this->failRemove) {
            $this->failRemove = false;
            throw new \RuntimeException("Cache remove failed");
        }
        unset($this->db[$className]);
    }
}
