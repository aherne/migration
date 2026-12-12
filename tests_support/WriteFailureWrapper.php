<?php

namespace Test\Lucinda\Migration\Support;

use Lucinda\Migration\Wrapper;

/**
 * Simulates file-opening failure while generating a migration
 */
class WriteFailureWrapper extends Wrapper
{
    /**
     * Simulates a failure while opening the generated migration file
     *
     * @param string $path Filesystem path inspected or loaded by this operation
     * @return mixed Resolved open migration file produced by this write failure
     * wrapper
     */
    protected function openMigrationFile(string $path)
    {
        return fopen("/dev/full", "w");
    }
}
