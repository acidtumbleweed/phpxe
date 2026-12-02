<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction;

/**
 * An instruction that owns child instructions (if, foreach, vars, component invocations...).
 */
abstract class InstructionArray implements IInstruction
{
    /** @var IInstruction[] */
    protected array $children = [];

    /** @return IInstruction[] */
    public function Children(): array
    {
        return $this->children;
    }

    public function AppendChild(IInstruction $instruction): void
    {
        $this->children[] = $instruction;
    }
}
