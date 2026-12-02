<?php

namespace Acidtumbleweed\Phpxe\Assembly\Collection;

use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * A request-time data set that <foreach collection="..."> iterates. Item fields are read with {field} inputs.
 */
interface ICollection
{
    function Count(): int;

    /**
     * Returns the field of the item at $index, or null if it doesn't exist. The field "." refers to the item itself.
     */
    function Field(int $index, string|int $field): ?IVariable;
}
