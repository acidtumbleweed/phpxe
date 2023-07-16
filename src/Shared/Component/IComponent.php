<?php

namespace Acidtumbleweed\Jetson\Shared\Component;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;

/**
 * The core interface for all components. A component can do
 * a few things, each incredibly important to its use. Each component
 * has a template which defines the overall markup that defines it.
 * They can also be processed at runtime, which alters how they are displayed.
 */
interface IComponent extends IPattern
{
    /**
     * Returns the markup that defines the layout of this component.
     * @return string
     */
    function Template(): string;

    /**
     * Processes this component at runtime, which may have an impact on
     * the result of this component's display.
     * @param IInstruction $instruction
     * @return bool
     */
    function Process(IInstruction $instruction): bool;
}
