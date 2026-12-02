<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

/**
 * Implemented by component classes that use some attributes themselves (in Process()). The compiler leaves those
 * attributes out of {...rest} in the component's template, exactly as if the template had used them by name.
 */
interface IConsumesAttributes
{
    /** @return string[] */
    public static function ConsumedAttributes(): array;
}
