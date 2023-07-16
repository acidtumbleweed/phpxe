<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStacks;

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
     * @param IAssemblyContext $req
     * @return InstructionResult
     */
    public static function Execute(array $instructions, IAssemblyContext $req): InstructionResult
    {
        foreach ($instructions as $instruction)
        {
            if ($instruction instanceof IInstruction)
            {
                $result = InstructionResult::Pending;

                if ($instruction instanceof IInstructionArray)
                    $req->Stack()->Push(CompilerStacks::Array->value, 0, $instruction);

                while ($result == InstructionResult::Pending)
                    $result = $instruction->Process($req);

                if ($result != InstructionResult::Pass)
                    return $result;
            }
        }

        return InstructionResult::Pass;
    }
}
