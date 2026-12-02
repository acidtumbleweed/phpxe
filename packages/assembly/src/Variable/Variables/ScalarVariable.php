<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

abstract class ScalarVariable implements IVariable
{
    use RestoresState;

    protected mixed $value = null;

    public function HasValue(): bool { return $this->value !== null; }

    public function GetValue(): mixed { return $this->value; }

    public function IsTruthy(): bool { return (bool)$this->value; }

    public function __toString(): string { return (string)$this->value; }
}
