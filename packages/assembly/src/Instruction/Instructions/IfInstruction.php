<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\IAssemblyContext;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\InputFetcher;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\BoolVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\FloatVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;
use Exception;

/**
 * An instruction that facilitates processing its children only if a condition
 * evaluates to its desired state.
 */
final class IfInstruction extends InstructionArray
{
    /**
     * @param string|false $condition The name of the condition that will be checked when processed.
     * @param bool $not Whether the desired result should be false instead of true.
     */
    public function __construct(
        private readonly IInput|false $condition = false,
        private readonly bool $not = false
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        $inst = new IfInstruction($arr['condition'], $arr['not']);
        $inst->__set_state_parent($arr);
        return $inst;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        // If a condition was never set this is invalid
        if ($this->condition === false)
            return InstructionResult::Fail;

        $value = InputFetcher::Fetch($asm, $this->condition);

        // This input is being ignored
        if ($value === true)
            return InstructionResult::Pass;

        if ($value === false)
            return InstructionResult::Fail;

        if ($value instanceof IVariable)
        {
            $evaluation = false;

            if ($value instanceof BoolVariable)
                $evaluation = $value->GetValue();
            elseif ($value instanceof IntVariable || $value instanceof FloatVariable)
                $evaluation = $value->GetValue() > 0;

            if ($evaluation == !$this->not)
            {
                if (!$this->PushArrayStack($asm))
                    return InstructionResult::Fail;

                $result = $this->ProcessChildren($asm);

                if (!$this->PopArrayStack($asm))
                    return InstructionResult::Fail;

                return $result;
            }

            return InstructionResult::Pass;
        }

        return InstructionResult::Fail;
    }
}
