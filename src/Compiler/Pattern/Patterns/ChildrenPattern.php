<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\ChildrenInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElementType;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;

/**
 * The Children Pattern allows component markup to process its children elements.
 * Since a component is represented by markup, this element allows the user to determine where
 * its nested children should be displayed.
 *
 * Pattern Usage:
 * <children />
 * <children level="1" />
 *
 * ! Nested elements not supported, singular only
 * ! The level parameter is optional and allows you to specify which parent level to execute
 *
 * Pattern Example:
 * - Assume that the following the template for a button component
 * <div class="my-button-style">
 *  <children />
 * </div>
 *
 * - Now, wherever you use a button, whatever you have authored between its beginning & end element will be
 *   displayed only where your children element is:
 *
 * <MyButton>
 *  This text will become a Html instruction that is a child to the MyButton component instance.
 *  This text will only be visible if the <children /> element is found in its template.
 * </MyButton>
 */
final class ChildrenPattern implements IPattern
{
    /**
     * @inheritDoc
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        // Enforce that all children elements are singular
        if ($element->Type() != ParsedElementType::Singular)
            return false;

        $level = 0;

        if ($element->HasAttribute('level'))
        {
            $potential = $element->GetAttribute('level');

            if (!is_numeric($potential))
                return false;

            $level = intval($potential);
        }

        return new ChildrenInstruction($level);
    }

    /**
     * @inheritDoc
     */
    function OnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool { return true; }

    /**
     * @inheritDoc
     */
    function OnEndChildElement(ParsedElement $element, ICompilerContext $com): bool { return true; }

    /**
     * @inheritDoc
     */
    function OnEndParse(ParsedElement $element, ICompilerContext $com): bool
    {
        return strcmp($element->Name(), 'children') == 0;
    }
}
