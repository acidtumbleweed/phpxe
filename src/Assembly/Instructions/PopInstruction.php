<?php

namespace Acidtumbleweed\Jetson\Assembly\Instructions;

use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;

/**
 * A PopInstruction is used to update the stack for an assembly's execution.
 * Certain instructions are pushed onto a stack, which need to be popped when their
 * end element is parsed.
 */
final class PopInstruction implements IInstruction
{
    /**
     * @param CompilerStacks[] $stacks
     */
    public function __construct(
        private readonly array $stacks
    ) {}

    /**
     * @inheritDoc
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        if (count($this->stacks) > 0)
        {
            foreach ($this->stacks as $toPop)
            {
                if (!is_string($toPop) && !is_int($toPop))
                    return InstructionResult::Fail;

                if ($asm->Stack()->Pop($toPop) === false)
                    return InstructionResult::Fail;
            }
        }

        return InstructionResult::Pass;
    }
}