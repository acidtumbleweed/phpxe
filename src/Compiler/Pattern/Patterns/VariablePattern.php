<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\VariableInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Parser\ParsedElementType;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;

/**
 * The variable pattern allows users to easily display variables in their markup.
 *
 * Pattern Usage:
 * - Assuming a variable has been defined, its value can be displayed like this
 * <var name="MyVariable" />
 */
final class VariablePattern implements IPattern
{
    /**
     * @inheritDoc
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com): IInstruction|false
    {
        // Enforce singular elements only
        if ($element->Type() != ParsedElementType::Singular)
            return false;

        // Require that the variable name is provided
        if (!$element->HasAttribute('name'))
            return false;

        return new VariableInstruction($element->GetAttribute('name'));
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
        return strcmp($element->Name(), 'var') == 0;
    }
}
