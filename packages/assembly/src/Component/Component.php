<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * Convenience base class for runtime components.
 */
abstract class Component implements IComponent
{
    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        return true;
    }
}
