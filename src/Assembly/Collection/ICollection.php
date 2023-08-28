<?php

namespace Acidtumbleweed\Jetson\Assembly\Collection;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

/**
 * The core interface for all collections, a container of objects that can be accessed by key or handle.
 */
interface ICollection
{
    function Count(): int;

    function RetrieveItem(int $index, IntVariable|StringVariable $handle): IVariable|false;
}

