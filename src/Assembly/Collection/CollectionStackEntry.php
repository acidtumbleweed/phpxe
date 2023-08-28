<?php

namespace Acidtumbleweed\Jetson\Assembly\Collection;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

final class CollectionStackEntry
{
    private int $index = -1;

    public function __construct(
        private readonly ICollection $collection
    ) {}

    public function Collection(): ICollection
    {
        return $this->collection;
    }

    public function Index(): int
    {
        return $this->index;
    }

    public function Reset(): void
    {
        $this->index = -1;
    }

    public function Next(): bool
    {
        $last = $this->Collection()->Count()-1;
        if ($this->index == $last)
            return false;
        ++$this->index;
        return true;
    }

    public function Retrieve(IntVariable|StringVariable $handle): IVariable|false
    {
        return $this->Collection()->RetrieveItem($this->index, $handle);
    }
}
