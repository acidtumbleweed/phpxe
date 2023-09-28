<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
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

        if ($value === false)
            return InstructionResult::Fail;

        if ($value instanceof IVariable)
            $value = ($value instanceof StringVariable) ? $value->GetValue() : strval($value->GetValue());

        // If a condition doesn't evaluate to true, that isn't an error
        // However, this instruction only processes its children if it does.
        // If 'not' is true, it means, we want the condition to evaluate to false.
        if ($asm->Conditions()->Evaluate($value) != $this->not)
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
}
