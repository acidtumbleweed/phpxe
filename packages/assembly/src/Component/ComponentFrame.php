<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;

/**
 * Runtime record of one active component invocation.
 */
final class ComponentFrame
{
    public function __construct(
        public readonly ComponentInstruction $instruction,
        public readonly Assembly $assembly,
        public readonly int $scopeDepth
    ) {}
}
