<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\IAssemblyContext;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\InputFetcher;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;
use Exception;

/**
 * An input instruction is a way for users to inject inputs as elements within their markup, so that it isn't
 * just limited to element names and attributes.
 * Example: <[input name]>
 * Note: All input instructions do not support having nested children elements and should be treated as such.
 */
final class InputInstruction implements IInstruction
{
    public function __construct(
        private readonly IInput $input
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new InputInstruction($arr['input']);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $input = InputFetcher::Fetch($asm, $this->input);

        // This input can be ignored
        if ($input === true)
            return InstructionResult::Pass;

        if ($input === false)
            return InstructionResult::Fail;
        elseif ($input instanceof IVariable)
            $input = ($input instanceof StringVariable) ? $input->GetValue() : strval($input->GetValue());

        echo $input;

        return InstructionResult::Pass;
    }
}