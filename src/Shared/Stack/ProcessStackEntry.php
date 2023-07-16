<?php

namespace Acidtumbleweed\Jetson\Shared\Stack;

/**
 * A structure containing information about an entry within a compiler stack.
 */
final readonly class ProcessStackEntry
{
    public function __construct(
        public string|int    $id,
        public ProcessStacks $stack,
        public object        $value
    ){}
}
