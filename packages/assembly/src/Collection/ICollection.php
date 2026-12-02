<?php

namespace Acidtumbleweed\Phpxe\Assembly\Collection;

use Acidtumbleweed\Phpxe\Assembly\IAssemblyContext;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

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

