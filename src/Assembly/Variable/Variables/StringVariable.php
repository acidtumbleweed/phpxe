<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable\Variables;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;

/**
 * A variable represented by a string.
 */
final class StringVariable implements IVariable
{
    public function __construct(
        private ?string $value = null
    ) {}

    public static function __set_state($arr)
    {
        return new StringVariable($arr['value']);
    }

    /**
     * @inheritDoc
     */
    function HasValue(): bool
    {
        return $this->value != null;
    }

    /**
     * @inheritDoc
     */
    function GetValue(): ?string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    function TrySet(string $input): bool
    {
        $this->value = $input;
        return true;
    }

    public function __toString(): string
    {
        return $this->HasValue() ? $this->value : 'null';
    }
}
