<?php

namespace Acidtumbleweed\Jetson\Assembly\Collection;

use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

interface ICollectionRegistry
{
    function HasCollection(string $handle): bool;

    function GetCollection(string $handle): ICollection|false;
}
