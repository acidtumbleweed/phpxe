<?php

namespace Acidtumbleweed\Phpxe\Assembly\Collection;

use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * The position of an active <foreach> loop.
 */
final class CollectionCursor
{
    public int $index = 0;

    public function __construct(
        public readonly ICollection $collection
    ) {}

    public function IsFirst(): bool { return $this->index === 0; }

    public function IsLast(): bool { return $this->index === $this->collection->Count() - 1; }

    public function Field(string|int $field): ?IVariable
    {
        return $this->collection->Field($this->index, $field);
    }
}
