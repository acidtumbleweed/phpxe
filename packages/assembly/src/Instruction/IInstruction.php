<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction;

use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * A single compiled step. Instructions write output directly and throw AssemblyException on failure.
 */
interface IInstruction
{
    function Process(Context $ctx): void;
}
