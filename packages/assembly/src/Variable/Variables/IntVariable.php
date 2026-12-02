<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

final class IntVariable extends ScalarVariable
{
    public function __construct(?int $value = null)
    {
        $this->value = $value;
    }

    public function GetValue(): ?int { return $this->value; }
}
