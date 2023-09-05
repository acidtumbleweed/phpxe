<?php

namespace Acidtumbleweed\Jetson\Compiler\Pattern\Patterns\Collection;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\Collection\IsLastInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPattern;

final class IsLastPattern implements IPattern
{

    /**
     * @inheritDoc
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com, mixed $data = null): IInstruction|false
    {
        return new IsLastInstruction($element->HasAttribute('not'));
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
