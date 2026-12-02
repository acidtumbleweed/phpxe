<?php

namespace Acidtumbleweed\Phpxe\Parser\Node;

use Acidtumbleweed\Phpxe\Parser\Position;

interface INode
{
    function Position(): Position;

    /** The node's source text exactly as authored. */
    function Raw(): string;
}
