<?php

namespace Lucinda\Migration;

/**
 * Encapsulates results of a Script up/down command, characterized by:
 * - class: name of Script class
 * - status: one of Status enum values
 */
class Result
{
    /**
     * Fully qualified class name selected for reflection or generation
     */
    private string $className;
    /**
     * Outcome or HTTP status selected for the response
     */
    private Status $status;
    /**
     * Failure retained or displayed after the operation did not complete
     */
    private ?\Throwable $throwable = null;

    /**
     * Saves results by name of Script class and status code
     *
     * @param string $className Fully qualified class name selected for
     * reflection or generation
     * @param Status $status Outcome or HTTP status selected for the response
     */
    public function __construct(string $className, Status $status)
    {
        $this->className = $className;
        $this->status = $status;
    }

    /**
     * Sets throwable that happened when up/down fails
     *
     * @param \Throwable $throwable Failure retained or displayed after the
     * operation did not complete
     */
    public function setThrowable(\Throwable $throwable): void
    {
        $this->throwable = $throwable;
    }

    /**
     * Sets throwable that happened when up/down command failed
     *
     * @return \Throwable | NULL Failure retained or displayed after the
     * operation did not complete
     */
    public function getThrowable(): ?\Throwable
    {
        return $this->throwable;
    }

    /**
     * Gets name of Script class (corresponding to file name)
     *
     * @return string Fully qualified class name selected for reflection or
     * generation
     */
    public function getClassName(): string
    {
        return $this->className;
    }

    /**
     * Gets status code associated with results of up/down command
     *
     * @return Status Outcome or HTTP status selected for the response
     */
    public function getStatus(): Status
    {
        return $this->status;
    }
}
