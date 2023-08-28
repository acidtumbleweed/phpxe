<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
use Exception;

/**
 * The variable group instruction pushes the specified group onto the stack
 * so that variable instructions can reference the new group instead.
 */
final class VariableGroupInstruction implements IInstruction
{
    public function __construct(
        private readonly IInput $path
    ) {}

    public static function __set_state($arr)
    {
        return new VariableGroupInstruction($arr['path']);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $path = InputFetcher::Fetch($asm, $this->path);

        if ($path === false)
            return InstructionResult::Fail;
        elseif ($path instanceof IVariable)
            $path = ($path instanceof StringVariable) ? $path->GetValue() : strval($path->GetValue());

        $tokens = preg_split('/', $path);

        if (!is_array($tokens))
            return InstructionResult::Fail;

        $count = count($tokens);

        // First grab the variable group on the stack
        $entry = $asm->Stack()->Peek(ProcessStacks::VariableGroup->value);

        // If there is no group on the stack, grab the root
        if ($entry === false)
        {
            // Need to path to something other than the root if nothing else is on the stack!
            if ($count == 0)
                return InstructionResult::Fail;

            $vars = $asm->Variables();
        }
        else
        {
            $vars = $entry->value;

            if (!($vars instanceof IVariableGroup))
                return InstructionResult::Fail;
        }

        $selected = $vars;

        for ($i=0; $i<$count; ++$i)
        {
            $selected = $selected->GetGroup($tokens[$i]);

            // We detected an invalid link in the token path for this group instruction
            if ($selected === false)
                return InstructionResult::Fail;
        }

        // Once we have our selected group, push it onto the stack
        if ($asm->Stack()->Push(ProcessStacks::VariableGroup->value, $tokens[$count-1], $selected) === false)
            return InstructionResult::Fail;

        return InstructionResult::Pass;
    }
}
