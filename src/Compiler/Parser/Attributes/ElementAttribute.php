<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser\Attributes;

use Acidtumbleweed\Jetson\Shared\Input\IInput;
use Acidtumbleweed\Jetson\Shared\Input\IInputContext;

/**
 * Represents a single attribute defined in Html markup where both the name
 * and value are stored as inputs for dynamic or static queries.
 */
final class ElementAttribute
{
    /**
     * @param IInput|true $value The optional value for this attribute or true if it only needs to be defined.
     */
    public function __construct(
        private readonly IInput|true $value
    ) {}

    /**
     * Retrieves this attribute's value input or true if it is only defined.
     * @return IInput|true
     */
    public function Value(): IInput|true { return $this->value; }
}
