<?php

namespace Acidtumbleweed\Jetson\Compiler\Instruction\Patterns;

use Acidtumbleweed\Jetson\Assembly\Element\ElementClosure;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\GenericVariableInput;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\ChildrenInstruction;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Instruction\IPattern;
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
    public function OnBeginParse(ParsedElement $element, ICompilerContext $com, mixed $data = null): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\ChildrenPattern::OnBeginParse()");
        {
            // Enforce that all children elements are singular
            if ($element->Closure() != ElementClosure::Single)
                return $com->Log()->LeaveMessage(Level::Error, "All children elements must be closed, it is currently {$element->Closure()->name}", false);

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

                if (!$levelInput instanceof IInput)
                    return $com->Log()->LeaveMessage(Level::Error, "Invalid input type detected for element - {$element->Name()}", false);
            }
            else
            {
                $com->Log()->Log(Level::Debug, "No 'level' attribute authored for this children element, ignoring");

                $levelInput = new GenericVariableInput(new IntVariable(0));
            }
        }
        return $com->Log()->Leave(
            new ChildrenInstruction($levelInput)
        );
    }

    /**
     * @inheritDoc
     */
    public function OnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool { return true; }

    /**
     * @inheritDoc
     */
    public function OnEndChildElement(ParsedElement $element, ICompilerContext $com): bool { return true; }

    /**
     * @inheritDoc
     */
    public function OnEndParse(ParsedElement $element, ICompilerContext $com): bool { return true; }
}
