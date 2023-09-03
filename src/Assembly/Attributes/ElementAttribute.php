<?php

namespace Acidtumbleweed\Jetson\Assembly\Attributes;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;

/**
 * Represents a single attribute defined in Html markup where both the name
 * and value are stored as inputs for dynamic or static queries.
 */
final class ElementAttribute
{
    /**
     * @param IInput[]|true $value The optional value for this attribute or true if it only needs to be defined.
     */
    public function __construct(
        private readonly array|bool $value
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new ElementAttribute($arr['value']);
    }

    /**
     * Retrieves this attribute's value input array or true if it is only defined.
     * @return IInput[]|true
     */
    public function Values(): array|bool { return $this->value; }
}
