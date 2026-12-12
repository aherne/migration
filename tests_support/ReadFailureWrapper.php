<?php

namespace Test\Lucinda\Migration\Support;

/**
 * Exercises template-read failure without moving or modifying source files
 */
final class ReadFailureWrapper extends \Lucinda\Migration\Wrapper
{
    /**
     * Selects an absent fixture path for this generation attempt
     *
     * @return string Deliberately missing template path
     */
    protected function getTemplatePath(): string
    {
        return __DIR__ . '/missing-template.php';
    }
}
