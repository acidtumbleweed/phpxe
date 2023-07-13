<?php

namespace Acidtumbleweed\Jetson\Assembly;

/**
 * The core interface for instructions that contain children
 * instructions associated by a string key. Unlike an array instruction,
 * a context's children must be explicitly processed.
 */
interface IInstructionContext extends IInstruction
{
    /**
     * Returns the child instruction that exists with the specified context or
     * false if it doesn't exist or an error occurred.
     * @param string|int $context
     * @return IInstruction|false
     */
    function InstructionByContext(string|int $context): IInstruction|false;

    /**
     * Sets the instruction at the specified context for this instruction and returns
     * whether the action succeeded or not.
     * @param string|int $context
     * @param IInstruction $i
     * @return bool
     */
    function SetInstructionByContext(string|int $context, IInstruction $i): bool;
}