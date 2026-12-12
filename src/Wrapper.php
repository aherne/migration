<?php

namespace Lucinda\Migration;

use Lucinda\Migration\Exceptions\Exception;

/**
 * Performs migration process based on XML received
 */
class Wrapper
{
    /**
     * Directory containing the migration implementation files
     */
    private string $folder;
    /**
     * Migration instances indexed by migration name
     *
     * @var array<string,Script>
     */
    private array $instances = [];
    /**
     * Ledger recording the status of previously executed migrations
     */
    private Cache $cache;

    /**
     * Sets up Cache and Script instances based on migration path received
     *
     * @param string $folder Directory containing the migration implementation
     * files
     * @param Cache $cache Ledger recording the status of previously executed
     * migrations
     * @throws Exception If   construct cannot complete with the supplied
     * dependencies
     */
    public function __construct(string $folder, Cache $cache)
    {
        // sets folder that stores migrations
        if (!file_exists($folder) || !is_dir($folder)) {
            throw new Exception("Migration folder not found: " . $folder);
        }
        $this->folder = $folder;

        // sets cache
        $this->cache = $cache;

        // sets migration classes instances
        $files = scandir($folder);
        foreach ($files as $classPath) {
            if (!str_ends_with($classPath, ".php")) {
                continue;
            }
            $loader = new ScriptLoader($folder . "/" . $classPath);
            $this->instances[$loader->getName()] = $loader->getScript();
        }
    }

    /**
     * Returns the source template used by generation
     *
     * @return string Absolute template path, overridable for controlled I/O
     */
    protected function getTemplatePath(): string
    {
        return __DIR__ . '/Templates/TemplateScript.php';
    }

    /**
     * Generates a migration class
     *
     * @return string Resolved generate produced by this wrapper
     * @throws Exception If generate cannot complete with the supplied
     * dependencies
     */
    public function generate(): string
    {
        $template = @file_get_contents(
            $this->getTemplatePath()
        );
        if ($template === false) {
            throw new Exception("Migration template could not be read");
        }

        do {
            $className = "Version" . (new \DateTimeImmutable())->format(
                "YmdHisu"
            );
            $path = $this->folder . "/" . $className . ".php";
            $handle = $this->openMigrationFile($path);
        } while ($handle === false && file_exists($path));

        if ($handle === false) {
            throw new Exception(
                "Migration file could not be created: " . $path
            );
        }

        $contents = str_replace("TemplateScript", $className, $template);
        try {
            $written = 0;
            $length = strlen($contents);
            while ($written < $length) {
                $bytes = @fwrite($handle, substr($contents, $written));
                if ($bytes === false || $bytes === 0) {
                    throw new Exception(
                        "Migration file could not be written: " . $path
                    );
                }
                $written += $bytes;
            }
        } finally {
            fclose($handle);
        }
        return $className;
    }

    /**
     * Opens a migration file for exclusive creation.
     *
     * @param string $path Filesystem path inspected or loaded by this operation
     * @return resource | false Resolved open migration file produced by this
     * wrapper
     */
    protected function openMigrationFile(string $path)
    {
        return @fopen($path, "x");
    }

    /**
     * Runs all remaining migration Script-s (those whose Status is
     * PENDING/FAILED) and returns results
     *
     * @return Result[] Assertion result carrying the check outcome and
     * diagnostic label
     */
    public function migrate(): array
    {
        $output = [];
        $cacheEntries = $this->cache->read();
        foreach ($this->instances as $className => $instance) {
            if (
                !isset(
                    $cacheEntries[$className]
                ) || $cacheEntries[$className] == Status::FAILED
            ) {
                $result = $this->goUp($className, $instance);
                $output[] = $result;
                if ($result->getThrowable()) {
                    break;
                }
            }
        }
        return $output;
    }

    /**
     * Runs DOWN (roll back) command migration Script (whose Status is PASSED)
     * and returns result
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @return ?Result Assertion result carrying the check outcome and
     * diagnostic label
     * @throws Exception If down cannot complete with the supplied dependencies
     */
    public function down(string $className): ?Result
    {
        if (!isset($this->instances[$className])) {
            throw new Exception($className . " not known!");
        }
        $cacheEntries = $this->cache->read();
        if (
            isset(
                $cacheEntries[$className]
            ) && $cacheEntries[$className] == Status::PASSED
        ) {
            return $this->goDown($className, $this->instances[$className]);
        }
        throw new Exception("Migration class not found or not in PASSED state");
    }

    /**
     * Runs UP (commit) command migration Script (whose Status is
     * PENDING/FAILED) and returns result
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @return ?Result Assertion result carrying the check outcome and
     * diagnostic label
     * @throws Exception If up cannot complete with the supplied dependencies
     */
    public function up(string $className): ?Result
    {
        if (!isset($this->instances[$className])) {
            throw new Exception($className . " not known!");
        }
        $cacheEntries = $this->cache->read();
        if (
            !isset(
                $cacheEntries[$className]
            ) || $cacheEntries[$className] == Status::FAILED
        ) {
            return $this->goUp($className, $this->instances[$className]);
        }
        throw new Exception("Migration class already in PASSED state");
    }

    /**
     * Executes UP (commit) command on Script, updates Cache and returns Result
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @param Script $instance Migration implementation whose up or down
     * operation is executed
     * @return Result Assertion result carrying the check outcome and diagnostic
     * label
     */
    private function goUp(string $className, Script $instance): Result
    {
        try {
            $instance->up();
        } catch (\Throwable $throwable) {
            $this->cache->add($className, Status::FAILED);
            $result = new Result($className, Status::FAILED);
            $result->setThrowable($throwable);
            return $result;
        }

        $this->cache->add($className, Status::PASSED);
        return new Result($className, Status::PASSED);
    }

    /**
     * Executes DOWN (roll back) command on Script, updates Cache and returns
     * Result
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @param Script $instance Migration implementation whose up or down
     * operation is executed
     * @return Result Assertion result carrying the check outcome and diagnostic
     * label
     */
    private function goDown(string $className, Script $instance): Result
    {
        try {
            $instance->down();
        } catch (\Throwable $throwable) {
            $result = new Result($className, Status::FAILED);
            $result->setThrowable($throwable);
            return $result;
        }

        $this->cache->remove($className);
        return new Result($className, Status::PASSED);
    }
}
