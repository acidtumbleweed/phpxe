<?php

namespace Acidtumbleweed\Phpxe\Assembly;

/**
 * Generic `__set_state` so every assembly class can be exported with `var_export()` (the PHP pipeline) without
 * hand-written, easy-to-drift factories. Properties must be declared in the using class or be protected in a parent.
 */
trait RestoresState
{
    public static function __set_state(array $state): static
    {
        $object = (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
        foreach ($state as $key => $value)
            $object->$key = $value;
        return $object;
    }
}
