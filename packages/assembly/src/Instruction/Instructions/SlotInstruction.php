<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * <slot name="head">...</slot> inside a component invocation: named content, rendered by the component's template
 * with <children slot="head" />. It is collected by the ComponentInstruction and never executed in place.
 */
final class SlotInstruction extends InstructionArray
{
    use RestoresState;

    public function __construct(
        private string $name
    ) {}

    public function Name(): string { return $this->name; }

    public function Process(Context $ctx): void
    {
    }
}
