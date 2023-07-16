<?php

namespace Acidtumbleweed\Jetson\Assembly\Instructions;

use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;

/**
 * Processes its parent's children elements, assuming its parent has any.
 */
final class ChildrenInstruction implements IInstruction
{
    /**
     * @param int $level The level on the stack to process.
     */
    public function __construct(
        private readonly int $level = 0
    ) {}

    public static function __set_state($arr)
    {
        return new ChildrenInstruction($arr['level']);
    }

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