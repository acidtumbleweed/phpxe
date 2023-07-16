<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\IfInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElementType;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;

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
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        // Enforce that all children elements are open-ended
        if ($element->Type() != ParsedElementType::Begin)
            return false;

        // Ensure that there is an authored condition for this if statement
        if (!$element->HasAttribute('cond'))
            return false;

        $condition = $element->GetAttribute('cond');

        // Confirm that the value is an actual string and not just defined
        if (!is_string($condition))
            return false;

        return new IfInstruction($condition, $element->HasAttribute('not'));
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
        return strcmp($element->Name(), 'if') == 0;
    }
}
