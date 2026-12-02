<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

final class FloatVariable extends ScalarVariable
{
    public function __construct(?float $value = null)
    {
        $this->value = $value;
    }

    public function GetValue(): ?float { return $this->value; }
}
