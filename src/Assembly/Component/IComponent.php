<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;

/**
 * The core interface for all components. A component can do
 * a few things, each incredibly important to its use. Each component
 * has a template which defines the overall markup that defines it.
 * They can also be processed at runtime, which alters how they are displayed.
 * TODO: Shouldn't be an IPattern and should instead have a new IComponentPattern interface that is associated to a component type
 */
interface IComponent
{
    /**
     * Returns the markup that defines the layout of this component.
     * TODO: This should be detached from the component itself since it is only required at compile time
     * @return string
     */
    function Template(): string;

    /**
     * Processes this component at request time, which may have an impact on
     * the result of this component's display.
     * @param IInstruction $instruction
     * @param mixed|null $data
     * @return bool
     */
    function Process(IInstruction $instruction, mixed $data = null): bool;
}
