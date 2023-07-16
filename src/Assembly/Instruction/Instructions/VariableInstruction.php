<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStackEntry;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;

/**
 * The variable instruction allows the user to display a variable's value.
 */
final class VariableInstruction implements IInstruction
{
    public function __construct(
        private readonly string $variable
    ) {}

    public static function __set_state($arr)
    {
        return new VariableInstruction($arr['variable']);
    }

    /**
     * @inheritDoc
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $vars = $this->_GetVariableGroup($asm);

        if ($vars === false)
            return InstructionResult::Fail;

        $var = $vars->GetVariable($this->variable);

        if (!($var instanceof IVariable))
            return InstructionResult::Fail;

        echo $var;

        return InstructionResult::Pass;
    }

    /**
     * Retrieves the variable group which should be used to access variables from.
     * @param IAssemblyContext $asm
     * @return IVariableGroup|false
     */
    private function _GetVariableGroup(IAssemblyContext $asm): IVariableGroup|false
    {
        $vars = $asm->Stack()->Peek(CompilerStacks::VariableGroup->value);

        if ($vars instanceof CompilerStackEntry)
        {
            if ($vars->value instanceof IVariableGroup)
                return $vars->value;
            else
                return false;
        }

        return $asm->Variables();
    }
}
