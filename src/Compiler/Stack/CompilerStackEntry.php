<?php

namespace Acidtumbleweed\Jetson\Compiler\Stack;

/**
 * A structure containing information about an entry within a compiler stack.
 */
final readonly class CompilerStackEntry
{
    public function __construct(
        public string|int $id,
        public CompilerStacks $stack,
        public object $value,
        public bool $pattern
    ){}
}