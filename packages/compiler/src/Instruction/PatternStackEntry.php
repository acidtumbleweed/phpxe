<?php

namespace Acidtumbleweed\Phpxe\Compiler\Instruction;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;

/**
 * A PatternStackEntry represents an element on the pattern stack, where each pattern
 * that's pushed is associated with an instruction.
 */
final class PatternStackEntry
{
    public function __construct(
        public IPattern $pattern,
        public IInstruction $instruction
    ) {}
}
