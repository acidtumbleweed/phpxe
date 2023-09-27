<?php

namespace Acidtumbleweed\Jetson\Compiler\Input\Patterns;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\ComponentAttributeInput;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
use Acidtumbleweed\Jetson\Compiler\Input\IInputPattern;

/**
 * A special feature for components is the ability to use its authored attributes within its children's elements.
 * For example, you can define your own custom parameters that serve specific purposes in your component markup or do
 * things like override the style of a child.
 */
final class ComponentAttributeInputPattern implements IInputPattern
{
    /**
     * @inheritDoc
     */
    public function Create(string|int $handle): IInput|false
    {
        if (!is_string($handle))
            return false;

        $array = [];

        $tokens = preg_split(',', $handle);

        if ($tokens !== false)
        {
            foreach ($tokens as $token)
            {
                $array []= new StringVariable(trim($token));
            }
        }
        else
        {
            $array []= new StringVariable($handle);
        }

        return new ComponentAttributeInput(new ArrayVariable($array));
    }
}