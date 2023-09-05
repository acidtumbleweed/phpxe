<?php

namespace Acidtumbleweed\Jetson\Assembly\Collection;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

/**
 * The core interface for all collections, a container of objects that can be accessed by key or handle.
 */
interface ICollection
{
    /**
     * Returns the number of items in this collection.
     * @return int
     */
    function Count(): int;

    /**
     * Returns the item value in a collection at the given iterator index & item name or index.
     * @param int $index
     * @param IntVariable|StringVariable $handle
     * @return IVariable|false
     */
    function RetrieveItem(int $index, IntVariable|StringVariable $handle): IVariable|false;
}

