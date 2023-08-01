<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;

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
     * When the class extending this one performs a __set_state, it should call this so that its instructions
     * can be properly stored.
     * @param array $arr
     * @return void
     */
    protected function __set_state_parent(array $arr): void
    {
        $this->instructions = $arr['instructions'];
    }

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
