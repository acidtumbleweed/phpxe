<?php

namespace Acidtumbleweed\Jetson\Compiler\Input\Patterns;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\CollectionItemInput;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
use Acidtumbleweed\Jetson\Compiler\Input\IInputPattern;
use Acidtumbleweed\Jetson\Compiler\Variable\VariableGuesser;

final class CollectionItemInputPattern implements IInputPattern
{
    /**
     * @inheritDoc
     */
    function Create(string|int $handle): IInput|false
    {
        $potential = VariableGuesser::Create($handle);

        if ($potential instanceof StringVariable || $potential instanceof IntVariable)
            return new CollectionItemInput($potential);

        return false;
    }
}