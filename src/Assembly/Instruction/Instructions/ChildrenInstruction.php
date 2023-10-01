<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStackEntry;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Exception;

/**
 * Processes its parent's children elements, assuming its parent has any.
 */
final class ChildrenInstruction implements IInstruction
{
    /**
     * @param IInput $level The level on the stack to process.
     */
    public function __construct(
        private readonly IInput $level
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new ChildrenInstruction($arr['level']);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $value = InputFetcher::Fetch($asm, $this->level);
        
        if ($value instanceof IntVariable)
        {
            $array = $asm->Stack()->PeekLevel(ProcessStacks::Array->value, $value->GetValue());

            if ($array instanceof ProcessStackEntry && $array->value instanceof IInstructionArray)
                return $array->value->ProcessChildren($asm);

            return InstructionResult::Pass;
        }

        return InstructionResult::Fail;
    }
}
