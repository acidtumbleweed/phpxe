<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

final class BoolVariable extends ScalarVariable
{
    public function __construct(?bool $value = null)
    {
        $this->value = $value;
    }

    public function GetValue(): ?bool { return $this->value; }

    public function __toString(): string { return $this->value === null ? '' : ($this->value ? 'true' : 'false'); }
}
