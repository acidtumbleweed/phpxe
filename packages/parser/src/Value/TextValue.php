<?php

namespace Acidtumbleweed\Phpxe\Parser\Value;

final class TextValue implements IValue
{
    public function __construct(
        public readonly string $text
    ) {}

    public function Raw(): string { return $this->text; }

    public function Text(): string { return $this->text; }
}
