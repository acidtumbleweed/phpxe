<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;

/**
 * A variable represented by an array of anything (very loose, no rules, should not convert to string).
 */
class GenericArrayVariable extends ArrayVariable
{
    /**
     * @param array $data
     */
    public function __construct(
        array $data
    )
    {
        $this->value = $data;
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new GenericArrayVariable($arr['variables']);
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
