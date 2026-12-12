<?php

namespace Lucinda\Migration;

/**
 * Encapsulates a cache in which migration progress is saved along with
 * operations available
 */
interface Cache
{
    /**
     * Checks if cache exists physically
     *
     * @return bool True when exists holds for the current state
     */
    public function exists(): bool;

    /**
     * Creates cache if not exists
     */
    public function create(): void;

    /**
     * Gets script from cache by class name and runtime status
     *
     * @return array<string, Status> Ordered values assembled by this cache
     */
    public function read(): array;

    /**
     * Inserts or updates entry in cache by class name and runtime status
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @param Status $statusCode Execution status associated with the selected
     * migration or response
     */
    public function add(string $className, Status $statusCode): void;

    /**
     * Removes entry from cache by class name
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     */
    public function remove(string $className): void;
}
