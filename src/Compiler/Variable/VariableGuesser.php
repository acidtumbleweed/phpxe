<?php

namespace Acidtumbleweed\Jetson\Compiler\Variable;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\BoolVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\FloatVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

/**
 * The Variable Guesser takes an input string and guesses the best variable type, which may be
 * an int, float, bool or string by default if no pattern is found.
 */
final class VariableGuesser
{
    /**
     * This is the function that does all the guessing.
     * @param string $input
     * @return IVariable
     */
    public static function Create(string $input): IVariable
    {
        // Check to see if this is an int or a float
        if (is_numeric($input))
        {
            if (str_contains($input, '.'))
                return new FloatVariable(floatval($input));
            else
                return new IntVariable(intval($input));
        }

        // Check to see if this is a boolean
        $len = strlen($input);

        // Don't need to check this if the length is invalid for either case
        if ($len == 4 || $len == 5)
        {
            $lower = strtolower($input);

            // Compare to true or false
            $isTrue = strcmp($lower, 'true') == 0;
            $isFalse = !$isTrue && strcmp($lower, 'false') == 0;

            if ($isTrue || $isFalse)
            {
                if ($isTrue) return new BoolVariable(true);
                if ($isFalse) return new BoolVariable(false);
            }
        }

        // If not numeric or a boolean, this must be a string
        return new StringVariable($input);
    }
}
