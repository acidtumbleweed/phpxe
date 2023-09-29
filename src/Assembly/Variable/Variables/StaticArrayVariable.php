<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;

/**
 * A variable represented by an array.
 */
class StaticArrayVariable extends ArrayVariable
{
    /**
     * @param StringVariable[]|BoolVariable[]|IntVariable[]|FloatVariable[] $variables
     */
    public function __construct(
        array $variables
    )
    {
        $this->value = $variables;
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new StaticArrayVariable($arr['variables']);
    }

    /**
     * Returns this variable's string form.
     * @return string
     */
    public function __toString(): string
    {
        return implode('', $this->value);
    }

    /**
     * @inheritDoc
     */
    public function Compile(IAssemblyContext $asm): string
    {
        return $this->__toString();
    }
}
