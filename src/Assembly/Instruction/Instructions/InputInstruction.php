<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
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

    public static function __set_state($arr)
    {
        return new InputInstruction($arr['input']);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $potential = InputFetcher::Fetch($asm, $this->input);

        if ($potential === false)
            return InstructionResult::Fail;

        echo $potential;

        return InstructionResult::Pass;
    }
}