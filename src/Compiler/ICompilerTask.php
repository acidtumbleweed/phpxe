<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;

/**
 * The core interface for all compiler contexts, which provide
 * information about the current compiler's capability and source.
 */
interface ICompilerTask
{
    /**
     * Returns the source being compiled by this compiler or null if it doesn't exist.
     * @return string|null
     */
    function Source(): string|null;

    /**
     * Returns the compiler state for this task context, it contains current information
     * about the state of the task.
     * @return ICompilerState
     */
    function State(): ICompilerState;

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
     * Processes the next compiler iteration and captures its state.
     * @return InstructionResult
     */
    function Tick(): InstructionResult;
}
