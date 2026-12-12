<?php

namespace Test\Lucinda\Migration\Support;

use Lucinda\Migration\Status;

/**
 * Models a migration ledger with explicit one-operation failure controls
 */
class MockCache implements \Lucinda\Migration\Cache
{
    /**
     * Migration records retained in the in-memory cache double
     */
    private $db = [];
    /**
     * Whether the migration cache double reports an existing ledger
     */
    private bool $exists;
    /**
     * Records created by the migration or account-creation test double
     */
    private bool $created = false;
    /**
     * Whether the cache double simulates a ledger read failure
     */
    private bool $failRead = false;
    /**
     * Whether the cache double simulates a failure while recording a migration
     */
    private bool $failAdd = false;
    /**
     * Whether the cache double simulates a migration-record removal failure
     */
    private bool $failRemove = false;

    /**
     * Initializes the mock cache fixture and its retained inputs
     *
     * @param bool $exists Whether the migration cache double reports an
     * existing ledger
     */
    public function __construct(bool $exists = true)
    {
        $this->exists = $exists;
    }

    /**
     * Reports whether the migration cache double created its ledger
     *
     * @return bool Records created by the migration or account-creation test
     * double
     */
    public function wasCreated(): bool
    {
        return $this->created;
    }

    /**
     * Makes the migration cache double reject its next add operation
     *
     * @return void
     */
    public function failNextAdd(): void
    {
        $this->failAdd = true;
    }

    /**
     * Makes the migration cache double reject its next read operation
     *
     * @return void
     */
    public function failNextRead(): void
    {
        $this->failRead = true;
    }

    /**
     * Makes the migration cache double reject its next remove operation
     *
     * @return void
     */
    public function failNextRemove(): void
    {
        $this->failRemove = true;
    }

    /**
     * Reports whether the cache double has an initialized migration ledger
     *
     * @return bool Whether the migration cache double reports an existing
     * ledger
     */
    public function exists(): bool
    {
        return $this->exists;
    }

    /**
     * Creates the controlled record and retains it for subsequent assertions
     *
     * @return void
     */
    public function create(): void
    {
        $this->db = [];
        $this->exists = true;
        $this->created = true;
    }

    /**
     * Records a migration outcome unless the next-add failure flag is set
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @param Status $statusCode Execution status associated with the selected
     * migration or response
     * @return void
     * @throws \RuntimeException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function add(string $className, Status $statusCode): void
    {
        if ($this->failAdd) {
            $this->failAdd = false;
            throw new \RuntimeException("Cache add failed");
        }
        $this->db[$className] = $statusCode;
    }

    /**
     * Reads the controlled migration record or simulates its configured failure
     *
     * @return array<array-key, mixed> Migration records retained in the
     * in-memory cache double
     * @throws \RuntimeException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function read(): array
    {
        if ($this->failRead) {
            $this->failRead = false;
            throw new \RuntimeException("Cache read failed");
        }
        return $this->db;
    }

    /**
     * Removes the controlled migration record or simulates its configured
     * failure
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @return void
     * @throws \RuntimeException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function remove(string $className): void
    {
        if ($this->failRemove) {
            $this->failRemove = false;
            throw new \RuntimeException("Cache remove failed");
        }
        unset($this->db[$className]);
    }
}
