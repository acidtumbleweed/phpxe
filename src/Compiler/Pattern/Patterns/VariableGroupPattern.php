<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\VariableGroupInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;
use Acidtumbleweed\Jetson\Shared\Element\ElementClosure;
use Acidtumbleweed\Jetson\Shared\Input\IInput;
use Acidtumbleweed\Jetson\Shared\Input\IInputStatic;
use Monolog\Level;

/**
 * The variable pattern allows users to easily display variables in their markup.
 *
 * Pattern Usage:
 * - Assuming a variable has been defined, its value can be displayed like this
 *  <var_group path="path.to.another.nexted.group">
 *      <var name="MyVariable" />
 *  </var_group>
 *
 *  <var_group path="top.level">
 *      <var_group path="bottom.level">
 *          <var name="BottomLevelVar" />
 *      </var_group>
 *
 *      <p>
 *          Nesting allows you to control the usage of groups.
 *      </p>
 *
 *      <var name="TopLevelVar" />
 *  </var_group>
 *
 * ! When a variable group is pushed onto the stack, all var elements can only reference variables in the
 *   current group on the stack.
 */
final class VariableGroupPattern implements IPattern
{
    /**
     * @inheritDoc
     * @throws \Exception
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        $com->Log()->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\IfPattern::OnBeginParse()");
        {
            // Enforce begin elements only
            if ($element->Closure() == ElementClosure::Single)
                return $com->Log()->LeaveMessage(Level::Error, "All if elements must be closed or open", false);

            // Require that the variable name is provided
            if (!$element->HasAttribute('path'))
                return $com->Log()->LeaveMessage(Level::Error, "All var group elements must have a path defined, please use the attribute 'path'", false);

            $attr = $element->GetAttribute('path');

            if ($attr === false)
                return $com->Log()->LeaveMessage(Level::Error, "Failed to retrieve the 'path' attribute for this element - {$element->Name()}", false);

            $values = $attr->Values();

            if ($values === true)
                return $com->Log()->LeaveMessage(Level::Error, "No values defined for the for element - {$element->Name()}", false);
            elseif (!is_array($values))
                return $com->Log()->LeaveMessage(Level::Error, "Values are not a valid array for element - {$element->Name()}", false);
            elseif (count($values) != 1)
                return $com->Log()->LeaveMessage(Level::Error, "Exactly (and only) one value may be authored for element - {$element->Name()}", false);

            $pathInput = $values[0];

            if (!$pathInput instanceof IInputStatic)
                return $com->Log()->LeaveMessage(Level::Error, "Only static attribute values are supported for element - {$element->Name()}", false);
        }
        return $com->Log()->Leave(
            new VariableGroupInstruction($pathInput)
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
