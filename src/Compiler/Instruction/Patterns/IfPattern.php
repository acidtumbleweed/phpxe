<?php

namespace Acidtumbleweed\Jetson\Compiler\Instruction\Patterns;

use Acidtumbleweed\Jetson\Assembly\Element\ElementClosure;
use Acidtumbleweed\Jetson\Assembly\Input\IInputStatic;
use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\IfInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Instruction\IPattern;
use Exception;
use Monolog\Level;

/**
 * The If pattern is a simple pattern that requires the attribute "cond" which
 * is used in conjunction with the assembly context, where a view or component can set
 * a condition's evaluation on the backend.
 *
 * Pattern Usage:
 * <if cond="conditionName">
 *  <p>
 *      Anything inside the if element here will only be displayed in the request if the
 *      condition with the specified name evaluates to true. This condition is set on the back-end
 *      which allows designers to focus on the authoring while the backend can be responsible for
 *      properly communicating state variables & states.
 *  </p>
 * </if>
 *
 * You can also negate by using the "not" attribute:
 * <if not cond="conditionName">
 *  <if cond="otherCondition">
 *      <p>This is how you can achieve<p>
 *  </if>
 *  <if not cond="otherCondition">
 *      <p>A level of if/else behavior.</p>
 *  </if>
 * </if>
 */
final class IfPattern implements IPattern
{
    /**
     * @inheritDoc
     * @throws Exception
     */
    public function OnBeginParse(ParsedElement $element, ICompilerContext $com, mixed $data = null): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\IfPattern::OnBeginParse()");
        {
            // Enforce that all children elements are open-ended
            if ($element->Closure() == ElementClosure::Single)
                return $com->Log()->LeaveMessage(Level::Error, "All if elements must be closed or open", false);

            // Ensure that there is an authored condition for this if statement
            if (!$element->HasAttribute('cond'))
                return $com->Log()->LeaveMessage(Level::Error, "All if elements must have a condition defined, please use the attribute 'cond'", false);

            $attr = $element->GetAttribute('cond');

            if ($attr === false)
                return $com->Log()->LeaveMessage(Level::Error, "Failed to retrieve the 'cond' attribute for this element - {$element->Name()}", false);

            $values = $attr->Values();

            if ($values === true)
                return $com->Log()->LeaveMessage(Level::Error, "No values defined for the  for element - {$element->Name()}", false);
            elseif (!is_array($values))
                return $com->Log()->LeaveMessage(Level::Error, "Values are not a valid array for element - {$element->Name()}", false);
            elseif (count($values) != 1)
                return $com->Log()->LeaveMessage(Level::Error, "Exactly (and only) one value may be authored for element - {$element->Name()}", false);

            $conditionInput = $values[0];

            if (!$conditionInput instanceof IInputStatic)
                return $com->Log()->LeaveMessage(Level::Error, "Only static attribute values are supported for element - {$element->Name()}", false);
        }
        return $com->Log()->Leave(
            new IfInstruction($conditionInput, $element->HasAttribute('not'))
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
