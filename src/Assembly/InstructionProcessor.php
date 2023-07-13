<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;
use Acidtumbleweed\Jetson\Component\IComponentRegistry;

/**
 * A static helper class used to process an array of instructions.
 */
final class InstructionProcessor
{
    /**
     * Iterates and executes an array of instructions, awaiting anything that
     * pends and assuming all instructions to return a passing result or else
     * this action will be considered a failure.
     * @param CompilerStack $stack
     * @param IComponentRegistry $components
     * @param array $instructions
     * @return InstructionResult
     */
    public static function Execute(CompilerStack $stack, IComponentRegistry $components, array $instructions): InstructionResult
    {
        foreach ($instructions as $instruction)
        {
            if ($instruction instanceof IInstruction)
            {
                $result = InstructionResult::Pending;

                while ($result == InstructionResult::Pending)
                {
                    $result = $instruction->Process($stack, $components);
                }

                if ($result != InstructionResult::Pass)
                {
                    return $result;
                }
            }
        }

        return InstructionResult::Pass;
    }
}
