<?php

namespace Acidtumbleweed\Jetson\Assembly\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\InstructionProcessor;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;

/**
 * An abstract base class to help facilitate the implementation of
 * IInstructionArray if the management of the instructions can be done using
 * a default behavior.
 */
abstract class InstructionArray implements IInstructionArray
{
    /**
     * @var array Our children array of instructions.
     */
    protected array $instructions = [];

    /**
     * @inheritDoc
     */
    function ProcessChildren(IAssemblyContext $asm): InstructionResult
    {
        return InstructionProcessor::Execute($this->instructions, $asm);
    }

    /**
     * @inheritDoc
     */
    function InstructionCount(): int
    {
        return count($this->instructions);
    }

    /**
     * @inheritDoc
     */
    function InstructionAtIndex(int $index): IInstruction|false
    {
        return $this->instructions[$index];
    }

    /**
     * @inheritDoc
     */
    function AppendInstruction(IInstruction $i): bool
    {
        $this->instructions []= $i;
        return true;
    }
}
