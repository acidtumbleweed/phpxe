<?php

namespace Acidtumbleweed\Phpxe\Assembly\Scope;

/**
 * The position of an active <foreach> loop.
 */
final class LoopCursor
{
    public int $index = 0;

    public function __construct(
        public readonly int $count
    ) {}

    public function IsFirst(): bool { return $this->index === 0; }

    public function IsLast(): bool { return $this->index === $this->count - 1; }
}
