<?php

namespace Lucinda\Migration;

use Lucinda\Migration\Exceptions\Exception;

/**
 * Loads one migration while retaining its filename-based ledger identity
 *
 * The class may have a namespace or use the legacy global convention. Only
 * the class declared by this file with the matching short name is selected.
 */
final class ScriptLoader
{
    /** Filename stem used by commands, results and existing ledger entries */
    private string $name;

    /** Zero-argument migration constructed from the selected declaration */
    private Script $script;

    /**
     * Includes a migration and resolves its matching class declaration
     *
     * @param string $filePath Migration PHP file to load once
     * @throws Exception If the file or matching Script declaration is absent
     * @throws \Throwable If the script cannot be loaded or constructed
     */
    public function __construct(string $filePath)
    {
        if (!is_file($filePath)) {
            throw new Exception('Migration file not found: ' . $filePath);
        }
        $this->name = pathinfo($filePath, PATHINFO_FILENAME);
        $resolvedPath = realpath($filePath);
        include_once $filePath;
        foreach (get_declared_classes() as $className) {
            $reflection = new \ReflectionClass($className);
            if (
                $reflection->getFileName() !== $resolvedPath
                || $reflection->getShortName() !== $this->name
            ) {
                continue;
            }
            $script = new $className();
            if (!$script instanceof Script) {
                throw new Exception(
                    $this->name
                    . ' must be instanceof \Lucinda\Migration\Script'
                );
            }
            $this->script = $script;
            return;
        }
        throw new Exception('Migration class not found: ' . $this->name);
    }

    /**
     * Returns the stable command and ledger key
     *
     * @return string Filename stem, independent of the PHP namespace
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Returns the constructed migration
     *
     * @return Script Implementation owned by the migration coordinator
     */
    public function getScript(): Script
    {
        return $this->script;
    }
}
