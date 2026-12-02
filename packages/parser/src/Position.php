<?php

namespace Acidtumbleweed\Phpxe\Parser;

/**
 * A location in the source (1-based line and column, 0-based byte offset).
 */
final class Position
{
    public function __construct(
        public readonly int $offset,
        public readonly int $line,
        public readonly int $column
    ) {}

    public function __toString(): string
    {
        return "$this->line:$this->column";
    }
}
