<?php

namespace Acidtumbleweed\Jetson\Compiler\Instruction\Patterns\Collection;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\Collection\IsFirstInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Instruction\IPattern;

/**
 * Parses IsFirstInstruction for use in <foreach> elements.
 */
final class IsFirstPattern implements IPattern
{
    /**
     * @inheritDoc
     */
    public function OnBeginParse(ParsedElement $element, ICompilerContext $com, mixed $data = null): IInstruction|false
    {
        return new IsFirstInstruction($element->HasAttribute('not'));
    }

    /**
     * @inheritDoc
     */
    public function OnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function OnEndChildElement(ParsedElement $element, ICompilerContext $com): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function OnEndParse(ParsedElement $element, ICompilerContext $com): IInstruction|bool
    {
        return true;
    }
}
