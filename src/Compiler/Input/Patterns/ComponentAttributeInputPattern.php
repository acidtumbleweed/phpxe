<?php

namespace Acidtumbleweed\Jetson\Compiler\Input\Patterns;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\ComponentAttributeAllInput;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\ComponentAttributeInput;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StaticArrayVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
use Acidtumbleweed\Jetson\Compiler\Input\IInputParser;
use Acidtumbleweed\Jetson\Compiler\Input\IInputPattern;
use Acidtumbleweed\Jetson\Compiler\Parser\Parser;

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
    public function Create(IInputParser $inputParser, string|int $handle): IInput|false
    {
        if (!is_string($handle))
            return false;

        if (str_starts_with($handle, '*'))
        {
            $exclusions = null;

            $exclusionSearch = strpos($handle, '-');

            if ($exclusionSearch !== false)
            {
                $exclusionString = trim(substr($handle, $exclusionSearch+1));

                if (!empty($exclusionString))
                {
                    if (str_contains($exclusionString, ','))
                        $tokens = preg_split(',', $exclusionString, -1, PREG_SPLIT_NO_EMPTY);
                    else
                        $tokens = null;

                    if ($tokens == null && strlen($exclusionString) > 0)
                        $tokens = [ $exclusionString ];

                    if (is_array($tokens))
                    {
                        $exclusionArray = [];

                        foreach ($tokens as $token)
                        {
                            $potential = trim($token);

                            if (!empty($potential))
                                $exclusionArray []= $potential;
                        }

                        if (count($exclusionArray) > 0)
                            $exclusions = $exclusionArray;
                    }
                }
            }

            return new ComponentAttributeAllInput($exclusions, !Parser::ParsingAttributeQuotes());
        }
        else
        {
            $array = [];

            if (!str_contains($handle, ','))
                $tokens = false;
            else
                $tokens = preg_split(',', $handle, -1, PREG_SPLIT_NO_EMPTY);

            if ($tokens !== false)
            {
                foreach ($tokens as $token)
                {
                    // TODO: We should be able to support inputs here
                    $array []= new StringVariable(trim($token));
                }
            }
            else
            {
                // TODO: We should be able to support inputs here
                $array []= new StringVariable(trim($handle));
            }

            // TODO: We should be able to support inputs here
            return new ComponentAttributeInput(new StaticArrayVariable($array), !Parser::ParsingAttributeQuotes());
        }
    }
}