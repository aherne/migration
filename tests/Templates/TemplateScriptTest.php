<?php

namespace Test\Lucinda\Migration\Templates;

use Lucinda\Migration\Templates\TemplateScript;
use Lucinda\UnitTest\Validator\Booleans;

final class TemplateScriptTest
{
    public function up()
    {
        $script = new TemplateScript();
        return (new Booleans($script->up() === null))->assertTrue();
    }

    public function down()
    {
        $script = new TemplateScript();
        return (new Booleans($script->down() === null))->assertTrue();
    }
}
