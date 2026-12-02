<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input\Factories;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\CollectionItemInput;
use Acidtumbleweed\Phpxe\Compiler\Input\IInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\InputPosition;

final class CollectionItemInputFactory implements IInputFactory
{
    public function Create(string $handle, InputPosition $position): IInput
    {
        return new CollectionItemInput(ctype_digit($handle) ? (int)$handle : $handle);
    }
}
