<?php

namespace Test\Lucinda\Migration;

use Lucinda\Migration\Result;
use Lucinda\Migration\Status;
use Lucinda\UnitTest\Validator\Objects;
use Lucinda\UnitTest\Validator\Booleans;
use Lucinda\UnitTest\Validator\Strings;

class ResultTest
{
    private $result;
    private $initialThrowable;

    public function __construct()
    {
        $this->result = new Result("Foo\\Bar", Status::FAILED);
        $this->initialThrowable = $this->result->getThrowable();
    }

    public function setThrowable()
    {
        $this->result->setThrowable(new \Exception("test"));
        return (new Objects(
            $this->result->getThrowable()
        ))->assertInstanceOf(\Exception::class);
    }


    public function getThrowable()
    {
        return [
            (new Booleans($this->initialThrowable === null))->assertTrue(),
            (new Strings(
                $this->result->getThrowable()->getMessage()
            ))->assertEquals("test")
        ];
    }


    public function getClassName()
    {
        return (new Strings(
            $this->result->getClassName()
        ))->assertEquals("Foo\\Bar");
    }


    public function getStatus()
    {
        return (new Strings(
            $this->result->getStatus()->name
        ))->assertEquals(Status::FAILED->name);
    }
}
