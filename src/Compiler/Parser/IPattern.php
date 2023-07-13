<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser;

use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Stack\IStackMap;

/**
 * The core interface for all compiler patterns, which defines custom
 * element patterns that can be processed into a series of custom instructions.
 */
interface IPattern
{
    /**
     * Invoked when the pattern is identified in the markup being parsed by a compiler.
     * It is the responsibility of this pattern to relinquish control of the parser when met
     * with its end.
     * @param ParsedElement $element
     * @param ICompilerContext $context
     * @param IParser $parser
     * @param IStackMap $stack
     * @return IInstruction|false
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $context, IParser $parser, IStackMap $stack): IInstruction|false;

    /**
     * @param ParsedElement $element
     * @param IStackMap $stack
     * @return void
     */
    function OnBeginChildElement(ParsedElement $element, IStackMap $stack): void;

    /**
     * @param ParsedElement $element
     * @param IStackMap $stack
     * @return void
     */
    function OnEndChildElement(ParsedElement $element, IStackMap $stack): void;

    /**
     * @param ParsedElement $element
     * @param IStackMap $stack
     * @return void
     */
    function OnEndParse(ParsedElement $element, IStackMap $stack): void;
}
