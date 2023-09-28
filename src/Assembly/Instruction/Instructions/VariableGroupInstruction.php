<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionArray;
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
final class VariableGroupInstruction extends InstructionArray
{
    public function __construct(
        private readonly IInput $path
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        $inst = new VariableGroupInstruction($arr['path']);
        $inst->__set_state_parent($arr);
        return $inst;
    }

    /**
     * Pushes any required entries onto the stack before processing the children of this element.
     * @param IAssemblyContext $asm
     * @param IVariableGroup $group
     * @return bool
     */
    private function _PushStacks(IAssemblyContext $asm, IVariableGroup $group): bool
    {
        return $this->PushArrayStack($asm)
            && $asm->Stack()->Push(ProcessStacks::VariableGroup->value, 0, $group);
    }

    /**
     * Pops any entries from the stack that have been pushed by this element.
     * @param IAssemblyContext $asm
     * @return bool
     */
    private function _PopStacks(IAssemblyContext $asm): bool
    {
        return $this->PopArrayStack($asm)
            && $asm->Stack()->Pop(ProcessStacks::VariableGroup->value);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function Process(IAssemblyContext $asm): InstructionResult
    {
        $group = $this->_RetrieveVariableGroup($asm);

        if ($group === false)
            return InstructionResult::Fail;

        // Once we have our selected group, push it onto the stack.
        // Whenever the variable group is requested, it will pull the last one on the stack or
        // the assembly will provide the root by default.
        if (!$this->_PushStacks($asm, $group))
            return InstructionResult::Fail;

        // Process our children with the group on the stack
        $result = $this->ProcessChildren($asm);

        if (!$this->_PopStacks($asm))
            return InstructionResult::Fail;

        // echo '<pre>'; print_r($this->instructions); echo '</pre>';

        return $result;
    }

    /**
     * @throws Exception
     */
    private function _RetrieveVariableGroup(IAssemblyContext $asm): IVariableGroup|false
    {
        $path = InputFetcher::Fetch($asm, $this->path);

        if ($path === false)
            return false;
        elseif ($path instanceof IVariable)
            $path = ($path instanceof StringVariable) ? $path->GetValue() : strval($path->GetValue());

        if (!str_contains($path, '/'))
            $tokens = [$path];
        else
            $tokens = preg_split('/', $path);

        $count = is_array($tokens) ? count($tokens) : 0;

        // First grab the variable group on the stack
        $entry = $asm->Stack()->Peek(ProcessStacks::VariableGroup->value);

        // If there is no group on the stack, grab the root
        if ($entry === false)
        {
            // Need to path to something other than the root if nothing else is on the stack!
            if ($count == 0)
                return false;

            $vars = $asm->Variables();
        }
        else
        {
            $vars = $entry->value;

            if (!($vars instanceof IVariableGroup))
                return false;
        }

        $selected = $vars;

        for ($i=0; $i<$count; ++$i)
        {
            $selected = $selected->GetGroup($tokens[$i]);

            // We detected an invalid link in the token path for this group instruction
            if ($selected === false)
                return false;
        }

        return $selected;
    }
}
