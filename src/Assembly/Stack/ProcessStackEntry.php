<?php

namespace Acidtumbleweed\Jetson\Assembly\Stack;

/**
 * A structure containing information about an entry within a compiler stack.
 */
final class ProcessStackEntry
{
    public function __construct(
        public string|int    $id,
        public ProcessStacks $stack,
        public object        $value
    ) {}
}
