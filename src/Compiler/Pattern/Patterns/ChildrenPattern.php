<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\ChildrenInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;
use Acidtumbleweed\Jetson\Shared\Element\ElementClosure;
use Acidtumbleweed\Jetson\Shared\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Shared\Input\IInputStatic;
use Acidtumbleweed\Jetson\Shared\Input\Inputs\TextInput;
use Exception;
use Monolog\Level;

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
     * @throws Exception
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ChildrenPattern::OnBeginParse()");
        {
            // Enforce that all children elements are singular
            if ($element->Closure() != ElementClosure::Single)
                return $com->Log()->LeaveMessage(Level::Error, "All children elements must be closed", false);

            if ($element->HasAttribute('level'))
            {
                $potential = $element->GetAttribute('level');

                if ($potential === false)
                    return $com->Log()->LeaveMessage(Level::Error, "The element has a 'level' attribute but failed to retrieve it for the element - {$element->Name()}", false);

                $values = $potential->Values();

                if ($values === true)
                    return $com->Log()->LeaveMessage(Level::Error, "No values defined for the  for element - {$element->Name()}", false);
                elseif (!is_array($values))
                    return $com->Log()->LeaveMessage(Level::Error, "Values are not a valid array for element - {$element->Name()}", false);
                elseif (count($values) != 1)
                    return $com->Log()->LeaveMessage(Level::Error, "Exactly (and only) one value may be authored for element - {$element->Name()}", false);

                $levelInput = $values[0];

                if (!$levelInput instanceof IInputStatic)
                    return $com->Log()->LeaveMessage(Level::Error, "Only static attribute values are supported for element - {$element->Name()}", false);
            }
            else
            {
                $com->Log()->Log(Level::Debug, "No 'level' attribute authored for this children element, ignoring");

                $levelInput = new TextInput('0');
            }
        }
        return $com->Log()->Leave(
            new ChildrenInstruction($levelInput)
        );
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
    function OnEndParse(ParsedElement $element, ICompilerContext $com): bool { return true; }
}
