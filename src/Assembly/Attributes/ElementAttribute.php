<?php

namespace Acidtumbleweed\Jetson\Assembly\Attributes;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\InputSequentialMixed;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\InputSequentialStatic;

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

    /**
     * Creates a sequential input for this element's attributes.
     * @return InputSequentialStatic|InputSequentialMixed|bool
     */
    public function GenerateInputSequential(): InputSequentialStatic|InputSequentialMixed|bool
    {
        if (!is_array($this->value))
            return true;

        $static = true;

        foreach ($this->value as $value)
        {
            if ($value instanceof IInputDynamic)
                $static = false;
        }

        if ($static)
            return new InputSequentialStatic($this->value);
        else
            return new InputSequentialMixed($this->value);
    }
}
