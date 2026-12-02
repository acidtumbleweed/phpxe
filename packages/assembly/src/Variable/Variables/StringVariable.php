<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

final class StringVariable extends ScalarVariable
{
    public function __construct(?string $value = null)
    {
        $this->value = $value;
    }

    public function GetValue(): ?string { return $this->value; }

    public function IsTruthy(): bool { return $this->value !== null && $this->value !== ''; }
}
