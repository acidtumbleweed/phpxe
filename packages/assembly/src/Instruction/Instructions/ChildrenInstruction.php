<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\IAssemblyContext;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\InputFetcher;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstructionArray;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Phpxe\Assembly\Stack\ProcessStackEntry;
use Acidtumbleweed\Phpxe\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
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
