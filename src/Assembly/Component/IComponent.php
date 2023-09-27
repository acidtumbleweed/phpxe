<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;

/**
 * The core interface for all components. A component can do
 * a few things, each incredibly important to its use. Each component
 * has a template which defines the overall markup that defines it.
 * They can also be processed at runtime, which alters how they are displayed.
 */
interface IComponent
{
    /**
     * Processes this component at request time, which may have an impact on
     * the result of this component's display.
     * @param IInstruction $instruction
     * @param IComponentAttributes $attributes
     * @return bool
     */
    function Process(IInstruction $instruction, IComponentAttributes $attributes): bool;
}
