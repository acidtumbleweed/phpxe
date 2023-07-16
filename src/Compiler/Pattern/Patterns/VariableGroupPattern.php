<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\VariableGroupInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElementType;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;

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
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        // Enforce begin elements only
        if ($element->Type() != ParsedElementType::Begin)
            return false;

        // Require that the variable name is provided
        if (!$element->HasAttribute('path'))
            return false;

        return new VariableGroupInstruction($element->GetAttribute('path'));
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
        return strcmp($element->Name(), 'var_group') == 0;
    }
}
