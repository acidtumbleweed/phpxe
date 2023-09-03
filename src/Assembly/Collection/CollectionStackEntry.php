<?php

namespace Acidtumbleweed\Jetson\Assembly\Collection;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

/**
 * Represents a stack entry for collections.
 */
final class CollectionStackEntry
{
    /**
     * Keeps track of which index we are iterating.
     * @var int
     */
    private int $index = -1;

    public function __construct(
        private readonly ICollection $collection
    ) {}

    /**
     * Returns a handle to the collection for this entry.
     * @return ICollection
     */
    public function Collection(): ICollection
    {
        return $this->collection;
    }

    /**
     * Returns the current iterating index for this collection stack entry.
     * @return int
     */
    public function Index(): int
    {
        return $this->index;
    }

    /**
     * Resets the current iterating index for this stack entry.
     * @return void
     */
    public function Reset(): void
    {
        $this->index = -1;
    }

    /**
     * Moves to the next item in the collection and returns true if this collection can continue iterating.
     * @return bool
     */
    public function Next(): bool
    {
        $last = $this->Collection()->Count()-1;
        if ($this->index == $last)
            return false;
        ++$this->index;
        return true;
    }

    /**
     * Retrieves the collection's current item's element by name or index.
     * @param IntVariable|StringVariable $handle
     * @return IVariable|false
     */
    public function Retrieve(IntVariable|StringVariable $handle): IVariable|false
    {
        return $this->Collection()->RetrieveItem($this->index, $handle);
    }
}
