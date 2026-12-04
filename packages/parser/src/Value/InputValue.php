<?php

namespace Acidtumbleweed\Phpxe\Parser\Value;

/**
 * An input such as {name}, {post[title]} or {...rest}. The parser only identifies it; the compiler decides what it means.
 */
final class InputValue implements IValue
{
    public function __construct(
        public readonly string $delimiters,
        public readonly string $handle
    ) {}

    public function Raw(): string { return $this->delimiters[0] . $this->handle . $this->delimiters[1]; }

    public function Text(): string { return $this->Raw(); }
}
