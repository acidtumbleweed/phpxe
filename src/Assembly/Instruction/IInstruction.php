<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;

/**
 * The core interface for all instructions. An instruction is a step in the process
 * that when combined, produce an entire response.
 */
interface IInstruction
{
    /**
     * Attempts to process this instruction in its given state.
     * @param IAssemblyContext $asm
     * @return InstructionResult
     */
    function Process(IAssemblyContext $asm): InstructionResult;
}
