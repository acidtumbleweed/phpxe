<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;

/**
 * The variable group instruction pushes the specified group onto the stack
 * so that variable instructions can reference the new group instead.
 */
final class VariableGroupInstruction implements IInstruction
{
    /**
     * @var array|string[] Represents the path of navigation
     */
    private array $tokens = [];

    public function __construct(array|string $path = null)
    {
        if (is_string($path))
        {
            $results = preg_split('.', $path, -1, PREG_SPLIT_NO_EMPTY);

            if (is_array($results))
                $this->tokens = $results;
        }
        elseif (is_array($path))
        {
            $this->tokens = $path;
        }
    }

    public static function __set_state($arr)
    {
        return new VariableGroupInstruction($arr['tokens']);
    }

    /**
     * @inheritDoc
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $count = count($this->tokens);

        // First grab the variable group on the stack
        $entry = $asm->Stack()->Peek(CompilerStacks::VariableGroup->value);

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
            $selected = $selected->GetGroup($this->tokens[$i]);

            // We detected an invalid link in the token path for this group instruction
            if ($selected === false)
                return InstructionResult::Fail;
        }

        // Once we have our selected group, push it onto the stack
        if ($asm->Stack()->Push(CompilerStacks::VariableGroup->value, $this->tokens[$count-1], $selected) === false)
            return InstructionResult::Fail;

        return InstructionResult::Pass;
    }
}
