<?php

namespace Test\Lucinda\Migration\Exceptions;

use Lucinda\Migration\Exceptions\Exception;
use Lucinda\UnitTest\Validator\Objects;

class ExceptionTest
{
    public function inheritance()
    {
        return (new Objects(
            new Exception("test")
        ))->assertInstanceOf(\Exception::class);
    }
}
