<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\ForEachInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;

/**
 * The ForEachPattern and ForEachInstruction combo allows the user to perform a series of instructions
 * for each item in a collection. For example, if a SQL query returns an array of results, you could access the
 * individual columns of data per item. This requires that the collection is defined in the backend.
 * <foreach collection="users">
 *  <p><{first}> <{last}>: <{email}></p>
 * </foreach>
 * Using the above example, for each item in the collection, it will display its first & last name followed by the email.
 */
final class ForEachPattern implements IPattern
{
    /**
     * @inheritDoc
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com, mixed $data = null): IInstruction|false
    {
        // Requires this one attribute so that we can determine which collection to reference.
        if (!$element->HasAttribute('id'))
            return false;

        $id = $element->GetAttribute('id');

        // If we failed to retrieve the ID, this failed!
        if ($id === false)
            return false;

        // There can be a number of potential values (because of html syntax) so we will always use
        // the first available one in the list.
        if (!is_array($id->Values()) || count($id->Values()) == 0)
            return false;

        $value = $id->Values()[0];

        return new ForEachInstruction($value);
    }

    /**
     * @inheritDoc
     */
    function OnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    function OnEndChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    function OnEndParse(ParsedElement $element, ICompilerContext $com): IInstruction|bool
    {
        return true;
    }
}
