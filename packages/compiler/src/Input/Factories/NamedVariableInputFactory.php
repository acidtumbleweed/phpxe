<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input\Factories;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\NamedVariableInput;
use Acidtumbleweed\Phpxe\Compiler\Input\IInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\InputPosition;

final class NamedVariableInputFactory implements IInputFactory
{
    public function Create(string $handle, InputPosition $position): IInput
    {
        return new NamedVariableInput($handle);
    }
}
