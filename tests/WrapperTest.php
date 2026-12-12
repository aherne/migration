<?php

namespace Test\Lucinda\Migration;

use Test\Lucinda\Migration\Support\MockCache;
use Test\Lucinda\Migration\Support\WriteFailureWrapper;
use Test\Lucinda\Migration\Support\ReadFailureWrapper;
use Lucinda\Migration\Exceptions\Exception;
use Lucinda\Migration\Status;
use Lucinda\Migration\Wrapper;
use Lucinda\UnitTest\Validator\Arrays;
use Lucinda\UnitTest\Validator\Booleans;
use Lucinda\UnitTest\Validator\Files;
use Lucinda\UnitTest\Validator\Objects;
use Lucinda\UnitTest\Validator\Strings;

class WrapperTest
{
    public function generate()
    {
        $folder = $this->createFolder();
        try {
            $wrapper = new Wrapper($folder, new MockCache());
            $firstClassName = $wrapper->generate();
            $secondClassName = $wrapper->generate();
            return [
                (new Strings($firstClassName))->assertSize(27),
                (new Strings($secondClassName))->assertSize(27),
                (new Strings(
                    $secondClassName
                ))->assertNotEquals($firstClassName),
                (new Files(
                    $folder . "/" . $firstClassName . ".php"
                ))->assertExists(),
                (new Files(
                    $folder . "/" . $firstClassName . ".php"
                ))->assertContains("class " . $firstClassName)
            ];
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function generatedNamespaceKeepsLedgerKey()
    {
        $folder = $this->createFolder();
        try {
            $cache = new MockCache();
            $name = (new Wrapper($folder, $cache))->generate();
            $wrapper = new Wrapper($folder, $cache);
            $result = $wrapper->up($name);
            $recorded = array_key_exists($name, $cache->read());
            $wrapper->down($name);
            return [
                (new Strings($result->getClassName()))->assertEquals($name),
                (new Booleans($recorded))->assertTrue(),
                (new Arrays($cache->read()))->assertSize(0),
            ];
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function migrate()
    {
        $folder = $this->createFolder();
        try {
            $suffix = bin2hex(random_bytes(4));
            $passedClass = $this->writeMigration(
                $folder,
                false,
                false,
                "Version100" . $suffix
            );
            $skippedClass = $this->writeMigration(
                $folder,
                false,
                false,
                "Version200" . $suffix
            );
            $failedClass = $this->writeMigration(
                $folder,
                true,
                false,
                "Version300" . $suffix
            );
            $afterFailureClass = $this->writeMigration(
                $folder,
                false,
                false,
                "Version400" . $suffix
            );
            $cache = new MockCache();
            $cache->add($skippedClass, Status::PASSED);
            $cache->add($failedClass, Status::FAILED);

            $results = (new Wrapper($folder, $cache))->migrate();
            $entries = $cache->read();
            return [
                (new Arrays($results))->assertSize(2),
                (new Strings(
                    $results[0]->getClassName()
                ))->assertEquals($passedClass),
                (new Strings(
                    $results[0]->getStatus()->name
                ))->assertEquals(Status::PASSED->name),
                (new Strings(
                    $results[1]->getClassName()
                ))->assertEquals($failedClass),
                (new Strings(
                    $results[1]->getStatus()->name
                ))->assertEquals(Status::FAILED->name),
                (new Objects(
                    $results[1]->getThrowable()
                ))->assertInstanceOf(\RuntimeException::class),
                (new Strings(
                    $results[1]->getThrowable()->getMessage()
                ))->assertEquals("up failed"),
                (new Booleans(isset($entries[$skippedClass])))->assertTrue(),
                (new Booleans(
                    isset($entries[$afterFailureClass])
                ))->assertFalse(),
                (new Strings(
                    $entries[$failedClass]->name
                ))->assertEquals(Status::FAILED->name)
            ];
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function down()
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder);
            $cache = new MockCache();
            $cache->add($className, Status::PASSED);
            $result = (new Wrapper($folder, $cache))->down($className);
            return [
                (new Strings(
                    $result->getStatus()->name
                ))->assertEquals(Status::PASSED->name),
                (new Arrays($cache->read()))->assertNotContainsKey($className)
            ];
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function up()
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder);
            $cache = new MockCache();
            $cache->add($className, Status::FAILED);
            $result = (new Wrapper($folder, $cache))->up($className);
            return [
                (new Strings(
                    $result->getStatus()->name
                ))->assertEquals(Status::PASSED->name),
                (new Strings(
                    $cache->read()[$className]->name
                ))->assertEquals(Status::PASSED->name)
            ];
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function invalidFolder()
    {
        return $this->assertException(
            fn() => new Wrapper(
                sys_get_temp_dir() . "/missing-" . bin2hex(random_bytes(8)),
                new MockCache()
            ),
            "Migration folder not found:"
        );
    }

    public function invalidScript()
    {
        $folder = $this->createFolder();
        try {
            $className = "Invalid" . bin2hex(random_bytes(8));
            file_put_contents(
                $folder . "/" . $className . ".php",
                "<?php class " . $className . " {}\n"
            );
            return $this->assertException(
                fn() => new Wrapper($folder, new MockCache()),
                "must be instanceof \\Lucinda\\Migration\\Script"
            );
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function ignoresNonPhpFiles()
    {
        $folder = $this->createFolder();
        try {
            file_put_contents($folder . "/README.txt", "not a migration");
            return (new Objects(
                new Wrapper($folder, new MockCache())
            ))->assertInstanceOf(Wrapper::class);
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function unknownUp()
    {
        return $this->assertUnknownOperation("up");
    }

    public function unknownDown()
    {
        return $this->assertUnknownOperation("down");
    }

    public function passedUp()
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder);
            $cache = new MockCache();
            $cache->add($className, Status::PASSED);
            return $this->assertException(
                fn() => (new Wrapper($folder, $cache))->up($className),
                "Migration class already in PASSED state"
            );
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function pendingDown()
    {
        return $this->assertInvalidDownState(null);
    }

    public function failedDown()
    {
        return $this->assertInvalidDownState(Status::FAILED);
    }

    public function failedUp()
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder, true);
            $cache = new MockCache();
            $result = (new Wrapper($folder, $cache))->up($className);
            return [
                (new Strings(
                    $result->getStatus()->name
                ))->assertEquals(Status::FAILED->name),
                (new Objects(
                    $result->getThrowable()
                ))->assertInstanceOf(\RuntimeException::class),
                (new Strings(
                    $result->getThrowable()->getMessage()
                ))->assertEquals("up failed"),
                (new Strings(
                    $cache->read()[$className]->name
                ))->assertEquals(Status::FAILED->name)
            ];
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function failedDownResult()
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder, false, true);
            $cache = new MockCache();
            $cache->add($className, Status::PASSED);
            $result = (new Wrapper($folder, $cache))->down($className);
            return [
                (new Strings(
                    $result->getStatus()->name
                ))->assertEquals(Status::FAILED->name),
                (new Objects(
                    $result->getThrowable()
                ))->assertInstanceOf(\RuntimeException::class),
                (new Strings(
                    $result->getThrowable()->getMessage()
                ))->assertEquals("down failed"),
                (new Arrays($cache->read()))->assertContainsKey($className)
            ];
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function cacheReadFailure()
    {
        $folder = $this->createFolder();
        try {
            $this->writeMigration($folder);
            $cache = new MockCache();
            $cache->failNextRead();
            try {
                (new Wrapper($folder, $cache))->migrate();
                return (new Booleans(
                    false
                ))->assertTrue("Cache read failure did not propagate");
            } catch (\RuntimeException $exception) {
                return (new Strings(
                    $exception->getMessage()
                ))->assertEquals("Cache read failed");
            }
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function cacheAddFailure()
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder);
            $cache = new MockCache();
            $cache->failNextAdd();
            try {
                (new Wrapper($folder, $cache))->up($className);
                return (new Booleans(
                    false
                ))->assertTrue("Cache add failure did not propagate");
            } catch (\RuntimeException $exception) {
                return (new Strings(
                    $exception->getMessage()
                ))->assertEquals("Cache add failed");
            }
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function cacheRemoveFailure()
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder);
            $cache = new MockCache();
            $cache->add($className, Status::PASSED);
            $cache->failNextRemove();
            try {
                (new Wrapper($folder, $cache))->down($className);
                return (new Booleans(
                    false
                ))->assertTrue("Cache remove failure did not propagate");
            } catch (\RuntimeException $exception) {
                return (new Strings(
                    $exception->getMessage()
                ))->assertEquals("Cache remove failed");
            }
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function generationCreateFailure()
    {
        if (DIRECTORY_SEPARATOR === "\\") {
            return (new Booleans(true))->assertTrue();
        }
        $folder = $this->createFolder();
        try {
            chmod($folder, 0555);
            return $this->assertException(
                fn() => (new Wrapper($folder, new MockCache()))->generate(),
                "Migration file could not be created:"
            );
        } finally {
            chmod($folder, 0755);
            $this->removeFolder($folder);
        }
    }

    public function generationReadFailure()
    {
        $folder = $this->createFolder();
        try {
            $wrapper = new ReadFailureWrapper($folder, new MockCache());
            $failed = false;
            try {
                $wrapper->generate();
            } catch (Exception $exception) {
                $failed = str_contains(
                    $exception->getMessage(),
                    "Migration template could not be read"
                );
            }
            return (new Booleans($failed))->assertTrue();
        } finally {
            $this->removeFolder($folder);
        }
    }

    public function generationWriteFailure()
    {
        if (DIRECTORY_SEPARATOR === "\\" || !file_exists("/dev/full")) {
            return (new Booleans(true))->assertTrue();
        }
        $folder = $this->createFolder();
        try {
            return $this->assertException(
                fn() => (new WriteFailureWrapper(
                    $folder,
                    new MockCache()
                ))->generate(),
                "Migration file could not be written:"
            );
        } finally {
            $this->removeFolder($folder);
        }
    }

    private function assertUnknownOperation(string $operation)
    {
        $folder = $this->createFolder();
        try {
            return $this->assertException(
                fn() => (new Wrapper(
                    $folder,
                    new MockCache()
                ))->{$operation}("UnknownMigration"),
                "UnknownMigration not known!"
            );
        } finally {
            $this->removeFolder($folder);
        }
    }

    private function assertInvalidDownState(?Status $status)
    {
        $folder = $this->createFolder();
        try {
            $className = $this->writeMigration($folder);
            $cache = new MockCache();
            if ($status) {
                $cache->add($className, $status);
            }
            return $this->assertException(
                fn() => (new Wrapper($folder, $cache))->down($className),
                "Migration class not found or not in PASSED state"
            );
        } finally {
            $this->removeFolder($folder);
        }
    }

    private function assertException(callable $callback, string $message)
    {
        try {
            $callback();
            return (new Booleans(
                false
            ))->assertTrue("Expected exception was not thrown");
        } catch (Exception $exception) {
            return (new Strings(
                $exception->getMessage()
            ))->assertContains($message);
        }
    }

    private function createFolder(): string
    {
        $folder = sys_get_temp_dir() . "/lucinda-migration-wrapper-" . bin2hex(
            random_bytes(8)
        );
        mkdir($folder);
        return $folder;
    }

    private function removeFolder(string $folder): void
    {
        foreach (glob($folder . "/*") ?: [] as $file) {
            if (is_dir($file)) {
                rmdir($file);
            } else {
                unlink($file);
            }
        }
        rmdir($folder);
    }

    private function writeMigration(
        string $folder,
        bool $failUp = false,
        bool $failDown = false,
        ?string $className = null
    ): string {
        $className ??= "Version" . date("YmdHis") . bin2hex(random_bytes(4));
        $up = $failUp ? "throw new \\RuntimeException('up failed');" : "";
        $down = $failDown ? "throw new \\RuntimeException('down failed');" : "";
        file_put_contents(
            $folder . "/" . $className . ".php",
            "<?php\nclass " . $className . " implements \\Lucinda\\Migration" .
                "\\Script\n"
            . "{\npublic function up(): void { " . $up . " }\n"
            . "public function down(): void { " . $down . " }\n}\n"
        );
        return $className;
    }
}
