<?php

namespace Test\Lucinda\Migration;

use Test\Lucinda\Migration\Support\MockCache;
use Lucinda\Migration\ConsoleExecutor;
use Lucinda\Migration\Exceptions\Exception;
use Lucinda\Migration\Status;
use Lucinda\UnitTest\Validator\Booleans;
use Lucinda\UnitTest\Validator\Files;
use Lucinda\UnitTest\Validator\Strings;

class ConsoleExecutorTest
{
    private string $folder;
    private MockCache $cache;

    public function __construct()
    {
        $this->folder = sys_get_temp_dir() . "/lucinda-migration-console-"
            . bin2hex(
                random_bytes(8)
            );
        mkdir($this->folder);
        $this->cache = new MockCache(false);
    }

    public function __destruct()
    {
        foreach (glob($this->folder . "/*") ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->folder);
    }

    public function execute()
    {
        $executor = new ConsoleExecutor($this->folder, $this->cache);
        $generateOutput = $this->capture($executor, "generate");
        $className = trim($generateOutput);

        $migrateOutput = $this->capture(
            new ConsoleExecutor($this->folder, $this->cache),
            "migrate"
        );
        $downOutput = $this->capture(
            new ConsoleExecutor($this->folder, $this->cache),
            "down",
            $className
        );
        $upOutput = $this->capture(
            new ConsoleExecutor($this->folder, $this->cache),
            "up",
            $className
        );

        $failedClassName = "VersionFailed" . bin2hex(random_bytes(8));
        file_put_contents(
            $this->folder . "/" . $failedClassName . ".php",
            "<?php\nclass " . $failedClassName . " implements \\Lucinda\\Mig" .
                "ration\\Script\n"
            . "{\npublic function up(): void { throw new " .
                "\\RuntimeException('migration failed'); }\n"
            . "public function down(): void {}\n}\n"
        );
        $failedOutput = $this->capture(
            new ConsoleExecutor($this->folder, $this->cache),
            "migrate"
        );

        $failedDownClassName = "VersionFailedDown" . bin2hex(random_bytes(8));
        file_put_contents(
            $this->folder . "/" . $failedDownClassName . ".php",
            "<?php\nclass " . $failedDownClassName . " implements " .
                "\\Lucinda\\Migration\\" .
                "Script\n"
            . "{\npublic function up(): void {}\n"
            . "public function down(): void { throw new " .
                "\\RuntimeException('rollback failed'); }\n}\n"
        );
        $this->cache->add($failedDownClassName, Status::PASSED);
        $failedDownOutput = $this->capture(
            new ConsoleExecutor($this->folder, $this->cache),
            "down",
            $failedDownClassName
        );

        $plainMigrateOutput = $this->removeAnsiCodes($migrateOutput);
        $plainDownOutput = $this->removeAnsiCodes($downOutput);
        $plainUpOutput = $this->removeAnsiCodes($upOutput);
        $plainFailedOutput = $this->removeAnsiCodes($failedOutput);
        $plainFailedDownOutput = $this->removeAnsiCodes($failedDownOutput);

        return [
            (new Booleans($this->cache->wasCreated()))->assertTrue(),
            (new Strings($className))->assertSize(27),
            (new Strings($className))->assertContains("Version"),
            (new Booleans(ctype_digit(substr($className, 7))))->assertTrue(),
            (new Files(
                $this->folder . "/" . $className . ".php"
            ))->assertExists(),
            (new Strings($plainMigrateOutput))->assertContains($className),
            (new Strings($plainMigrateOutput))->assertContains("PASSED"),
            (new Strings($plainDownOutput))->assertContains("PASSED"),
            (new Strings($plainUpOutput))->assertContains("PASSED"),
            (new Strings($plainFailedOutput))->assertContains($failedClassName),
            (new Strings($plainFailedOutput))->assertContains("FAILED"),
            (new Strings(
                $plainFailedOutput
            ))->assertContains("migration failed"),
            (new Strings($plainFailedDownOutput))->assertContains("FAILED"),
            (new Strings(
                $plainFailedDownOutput
            ))->assertContains("rollback failed"),
            (new Booleans(
                strtoupper(
                    substr(PHP_OS, 0, 3)
                ) === 'WIN' || str_contains($migrateOutput, "\e[")
            ))->assertTrue()
        ];
    }

    public function errorExitCodes()
    {
        $cases = [
            [
                "new \\Lucinda\\Migration\\ConsoleExecutor('missing" .
                    "-folder', new \\Test\\Lucinda\\Migration\\Support" .
                    "\\MockCache());",
                "Migration folder not found:"
            ],
            [
                "(new \\Lucinda\\Migration\\ConsoleExecutor(\$folde" .
                    "r, new \\Test\\Lucinda\\Migration\\Support\\MockCa" .
                    "che()))->execute('invalid');",
                "Unsupported operation: invalid"
            ],
            [
                "(new \\Lucinda\\Migration\\ConsoleExecutor(\$folde" .
                    "r, new \\Test\\Lucinda\\Migration\\Support\\MockCa" .
                    "che()))->execute('up');",
                "Class name not supplied!"
            ],
            [
                "(new \\Lucinda\\Migration\\ConsoleExecutor(\$folde" .
                    "r, new \\Test\\Lucinda\\Migration\\Support\\MockCa" .
                    "che()))->execute('up', 'UnknownMigration');",
                "UnknownMigration not known!"
            ],
            [
                "\$cache = new \\Test\\Lucinda\\Migration\\Support" .
                    "\\MockCache(); \$cache->failNextRead(); (new " .
                    "\\Lucinda\\Migration\\ConsoleExecutor(\$folder, " .
                    "\$cache))->execute('migrate');",
                "Cache read failed"
            ]
        ];
        $results = [];
        foreach ($cases as [$code, $message]) {
            [$output, $exitCode] = $this->runChildProcess($code);
            $results[] = (new Strings(
                $this->removeAnsiCodes($output)
            ))->assertContains($message);
            $results[] = (new Strings((string) $exitCode))->assertEquals("1");
        }
        return $results;
    }

    public function platformFormatting()
    {
        $executor = new ConsoleExecutor($this->folder, $this->cache);
        $reflection = new \ReflectionClass($executor);
        $property = $reflection->getProperty("isWindows");
        $statusMethod = $reflection->getMethod("getDecoratedStatus");
        $columnsMethod = $reflection->getMethod("getDecoratedColumns");
        $errorMethod = $reflection->getMethod("displayError");

        $property->setValue($executor, true);
        $windowsColumns = $columnsMethod->invoke(
            $executor,
            ["Status", "Message"]
        );
        $windowsStatuses = array_map(
            fn(Status $status) => $statusMethod->invoke($executor, $status),
            Status::cases()
        );
        ob_start();
        $errorMethod->invoke(
            $executor,
            new \RuntimeException("formatted error")
        );
        $windowsError = ob_get_clean();

        $property->setValue($executor, false);
        $unixStatuses = array_map(
            fn(Status $status) => (string) $statusMethod->invoke(
                $executor,
                $status
            ),
            Status::cases()
        );
        return [
            (new Strings($windowsColumns[0]))->assertEquals("STATUS"),
            (new Strings($windowsColumns[1]))->assertEquals("MESSAGE"),
            (new Strings($windowsStatuses[0]))->assertEquals("PENDING"),
            (new Strings($windowsStatuses[1]))->assertEquals("FAILED"),
            (new Strings($windowsStatuses[2]))->assertEquals("PASSED"),
            (new Strings(
                $windowsError
            ))->assertContains("ERROR: formatted error"),
            (new Strings($unixStatuses[0]))->assertContains("\e["),
            (new Strings($unixStatuses[1]))->assertContains("\e["),
            (new Strings($unixStatuses[2]))->assertContains("\e[")
        ];
    }

    private function capture(
        ConsoleExecutor $executor,
        string $operation,
        string $className = ""
    ): string {
        ob_start();
        $executor->execute($operation, $className);
        return ob_get_clean();
    }

    private function removeAnsiCodes(string $value): string
    {
        return preg_replace('/\e\[[0-9;]*m/', '', $value);
    }

    private function runChildProcess(string $code): array
    {
        $directory = __DIR__;
        while (!is_file($directory . '/vendor/autoload.php')) {
            $parent = dirname($directory);
            if ($parent === $directory) {
                throw new Exception('Composer autoloader not found');
            }
            $directory = $parent;
        }
        $autoload = $directory . '/vendor/autoload.php';
        $script = sys_get_temp_dir() . "/console-child-" . bin2hex(
            random_bytes(8)
        ) . ".php";
        file_put_contents(
            $script,
            "<?php\nrequire " . var_export(
                $autoload,
                true
            ) . ";\n"
            . "\$folder = " . var_export(
                $this->folder,
                true
            ) . ";\n" . $code . "\n"
        );
        $process = proc_open(
            escapeshellarg(PHP_BINARY) . " " . escapeshellarg($script),
            [1 => ["pipe", "w"], 2 => ["pipe", "w"]],
            $pipes,
            $this->folder
        );
        $output = stream_get_contents(
            $pipes[1]
        ) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        unlink($script);
        return [$output, $exitCode];
    }
}
