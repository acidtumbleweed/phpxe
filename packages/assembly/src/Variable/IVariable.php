<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable;

/**
 * A typed value passed between the back end, inputs, instructions and components.
 */
interface IVariable
{
    function HasValue(): bool;

    function GetValue(): mixed;

    /** How the value behaves in <if cond="...">. */
    function IsTruthy(): bool;

    /** The raw (unescaped) text form of the value. */
    function __toString(): string;
}
