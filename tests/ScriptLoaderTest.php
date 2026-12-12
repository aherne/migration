<?php

namespace Test\Lucinda\Migration;

use Lucinda\Migration\Exceptions\Exception;
use Lucinda\Migration\Script;
use Lucinda\Migration\ScriptLoader;
use Lucinda\UnitTest\Validator\Booleans;
use Lucinda\UnitTest\Validator\Objects;
use Lucinda\UnitTest\Validator\Strings;
use Test\Lucinda\Migration\Support\ScriptFixture;

final class ScriptLoaderTest
{
    public function getName()
    {
        $fixture = new ScriptFixture();
        $loader = new ScriptLoader($fixture->getPath());
        return (new Strings($loader->getName()))->assertEquals(
            $fixture->getName()
        );
    }

    public function getScript()
    {
        $fixture = new ScriptFixture();
        $loader = new ScriptLoader($fixture->getPath());
        return (new Objects($loader->getScript()))->assertInstanceOf(
            Script::class
        );
    }

    public function legacyGlobalScript()
    {
        $fixture = new ScriptFixture('');
        $loader = new ScriptLoader($fixture->getPath());
        return (new Strings(get_class($loader->getScript())))->assertEquals(
            $fixture->getName()
        );
    }

    public function missingFile()
    {
        $failed = false;
        try {
            new ScriptLoader(__DIR__ . '/missing-migration.php');
        } catch (Exception) {
            $failed = true;
        }
        return (new Booleans($failed))->assertTrue();
    }
}
