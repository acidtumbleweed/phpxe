<?php

namespace Acidtumbleweed\Phpxe\Parser\Value;

/**
 * One segment of a name or attribute value: literal text or an input.
 */
interface IValue
{
    /** The value exactly as authored. */
    function Raw(): string;
}
