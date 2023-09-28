<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;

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
    public function ProcessChildren(IAssemblyContext $asm): InstructionResult
    {
        return InstructionProcessor::Execute($this->instructions, $asm);
    }

    /**
     * @inheritDoc
     */
    public function InstructionCount(): int
    {
        return count($this->instructions);
    }

    /**
     * @inheritDoc
     */
    public function InstructionAtIndex(int $index): IInstruction|false
    {
        return $this->instructions[$index];
    }

    /**
     * @inheritDoc
     */
    public function AppendInstruction(IInstruction $i): bool
    {
        $this->instructions []= $i;
        return true;
    }

    /**
     * Invoked by inheriting classes so that it can be properly used on the stack.
     * @param IAssemblyContext $asm
     * @return bool
     */
    protected function PushArrayStack(IAssemblyContext $asm): bool
    {
        return $asm->Stack()->Push(ProcessStacks::Array->value, 0, $this);
    }

    /**
     * Invoked by inheriting classes so that it can be removed from the stack.
     * @param IAssemblyContext $asm
     * @return bool
     */
    protected function PopArrayStack(IAssemblyContext $asm): bool
    {
        return $asm->Stack()->Pop(ProcessStacks::Array->value) !== false;
    }
}
