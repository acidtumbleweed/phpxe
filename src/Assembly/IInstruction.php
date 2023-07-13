<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Component\IComponentRegistry;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;

/**
 * The core interface for all instructions. An instruction is a step in the process
 * that when combined, produce an entire response.
 */
interface IInstruction
{
    /**
     * Attempts to process this instruction in its given state.
     * @param CompilerStack $stack
     * @param IComponentRegistry $components
     * @return InstructionResult
     */
    function Process(CompilerStack $stack, IComponentRegistry $components): InstructionResult;
}
