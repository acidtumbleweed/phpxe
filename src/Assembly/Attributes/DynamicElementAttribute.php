<?php

namespace Acidtumbleweed\Jetson\Assembly\Attributes;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;

/**
 * Any dynamic element must be processed at request-time where the data for its
 * queries should be made available.
 */
final class DynamicElementAttribute
{
    /**
     * @param IInput $name The name input for this attribute.
     * @param ElementAttribute $attribute The attribute data for this dynamic one.
     */
    public function __construct(
        public readonly IInput $name,
        public readonly ElementAttribute $attribute
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new DynamicElementAttribute($arr['name'], $arr['attribute']);
    }
}
