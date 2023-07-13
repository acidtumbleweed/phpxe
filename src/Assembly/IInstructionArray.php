<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;
use Acidtumbleweed\Jetson\Component\IComponentRegistry;

/**
 * A special type of instruction that acts like a parent to a
 * list of child instructions.
 */
interface IInstructionArray extends IInstruction
{
    /**
     * Processes all the children contained as a child to this instruction.
     * Returns the result of processing all the children, where they must all pass
     * to be considered a successful execution.
     * @param CompilerStack $stack
     * @param IComponentRegistry $components
     * @return InstructionResult
     */
    function ProcessChildren(CompilerStack $stack, IComponentRegistry $components): InstructionResult;

    /**
     * Returns the number of instructions contained by this instruction array.
     * @return int
     */
    function InstructionCount(): int;

    /**
     * Returns the instruction at the specified index or false if the index is
     * out of range or an error occurred.
     * @param int $index
     * @return IInstruction|false
     */
    function InstructionAtIndex(int $index): IInstruction|false;

    /**
     * Appends a new instruction to this array's list and returns whether the
     * action succeeded or not.
     * @param IInstruction $i
     * @return bool
     */
    function AppendInstruction(IInstruction $i): bool;
}
