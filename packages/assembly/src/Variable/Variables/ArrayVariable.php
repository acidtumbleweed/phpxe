<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

final class ArrayVariable implements IVariable
{
    use RestoresState;

    public function __construct(
        private ?array $value = null
    ) {}

    public function HasValue(): bool { return $this->value !== null; }

    public function GetValue(): ?array { return $this->value; }

    public function IsTruthy(): bool { return !empty($this->value); }

    public function Count(): int { return count($this->value ?? []); }

    public function __toString(): string
    {
        return implode(' ', array_map(fn($v) => is_scalar($v) || $v instanceof \Stringable ? (string)$v : '', $this->value ?? []));
    }
}
