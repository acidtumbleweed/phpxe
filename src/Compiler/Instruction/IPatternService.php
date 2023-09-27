<?php

namespace Acidtumbleweed\Jetson\Compiler\Instruction;

use Acidtumbleweed\Jetson\Compiler\Logging\CompileLog;

interface IPatternService
{
    /**
     * Checks to see if this compiler contains a pattern with the specified key.
     * @param string $key
     * @return bool
     */
    function HasPattern(string $key): bool;

    /**
     * Returns the pattern given the specified key or null if it doesn't exist
     * or an error occurred.
     * @param string $key
     * @return object
     */
    function GetPattern(string $key): object;

    /**
     * Attempts to register the pattern of the given type to the specified key.
     * @param string $key
     * @param string $type
     * @param CompileLog $log
     * @return bool
     */
    function Register(string $key, string $type, CompileLog $log): bool;
}