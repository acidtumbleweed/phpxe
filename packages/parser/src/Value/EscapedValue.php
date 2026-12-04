<?php

namespace Acidtumbleweed\Phpxe\Parser\Value;

/**
 * An input written with a backslash in front, \{name}, to print it as it is: the output is {name}.
 * Only a backslash before something that would otherwise be an input is an escape; "\{ x }" stays as written.
 */
final class EscapedValue implements IValue
{
    public function __construct(
        public readonly string $text
    ) {}

    public function Raw(): string { return '\\' . $this->text; }

    public function Text(): string { return $this->text; }
}
