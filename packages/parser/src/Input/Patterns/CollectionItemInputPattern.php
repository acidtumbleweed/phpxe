<?php

namespace Acidtumbleweed\Phpxe\Parser\Input\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\CollectionItemInput;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;
use Acidtumbleweed\Phpxe\Parser\Input\IInputParser;
use Acidtumbleweed\Phpxe\Parser\Input\IInputPattern;
use Acidtumbleweed\Phpxe\Parser\Variable\VariableGuesser;

/**
 * A collection is an array of containers, where each container has the same layout.
 * An example of a collection is a table query, which can have many rows of data defined
 * by named columns.
 * This input only works when nested in a collection-based parent instruction such as ForEach.
 * Example usage:
 * <foreach id="DbQueryResults">
 *  <h3><{username}></h3>
 *  <p>Name: <{first}> <{last}></p>
 *  <p>Email: <{email}></p>
 * </foreach>
 */
final class CollectionItemInputPattern implements IInputPattern
{
    /**
     * @inheritDoc
     */
    public function Create(IInputParser $inputParser, string|int $handle): IInput|false
    {
        $potential = VariableGuesser::Create($handle);

        if ($potential instanceof StringVariable || $potential instanceof IntVariable)
            return new CollectionItemInput($potential);

        return false;
    }
}