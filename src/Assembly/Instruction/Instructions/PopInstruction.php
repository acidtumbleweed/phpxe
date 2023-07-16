<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;

/**
 * A PopInstruction is used to update the stack for an assembly's execution.
 * Certain instructions are pushed onto a stack, which need to be popped when their
 * end element is parsed.
 */
final class PopInstruction implements IInstruction
{
    /**
     * @param CompilerStacks $stack
     */
    public function __construct(
        private readonly CompilerStacks $stack
    ) {}

    public static function __set_state($arr)
    {
        return new PopInstruction($arr['stack']);
    }

    /**
     * @inheritDoc
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        return $asm->Stack()->Pop($this->stack->value) !== false ? InstructionResult::Pass : InstructionResult::Fail;
    }
}
