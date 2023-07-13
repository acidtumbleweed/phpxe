<?php

namespace Acidtumbleweed\Jetson\Assembly\Instructions;

use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;

final class ChildrenInstruction implements IInstruction
{
    public function __construct(
        private readonly int $level = 0
    ) {}

    /**
     * @inheritDoc
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $array = $asm->Stack()->PeekLevel(CompilerStacks::Array->value, $this->level);

        if ($array instanceof IInstructionArray)
            return $array->ProcessChildren($asm);

        return InstructionResult::Fail;
    }
}