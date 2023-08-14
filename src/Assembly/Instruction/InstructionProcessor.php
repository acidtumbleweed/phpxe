<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;

/**
 * A static helper class used to process an array of instructions.
 */
final class InstructionProcessor
{
    /**
     * Iterates and executes an array of instructions, awaiting anything that
     * pends and assuming all instructions to return a passing result or else
     * this action will be considered a failure.
     * @param array $instructions
     * @param IAssemblyContext $asm
     * @return InstructionResult
     */
    public static function Execute(array $instructions, IAssemblyContext $asm): InstructionResult
    {
        foreach ($instructions as $instruction)
        {
            if ($instruction instanceof IInstruction)
            {
                $result = InstructionResult::Pending;

                if ($instruction instanceof IInstructionArray)
                    $asm->Stack()->Push(ProcessStacks::Array->value, 0, $instruction);

                while ($result == InstructionResult::Pending)
                    $result = $instruction->Process($asm);

                if ($result != InstructionResult::Pass)
                    return $result;
            }
        }

        return InstructionResult::Pass;
    }
}
