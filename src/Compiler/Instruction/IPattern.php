<?php

namespace Acidtumbleweed\Jetson\Compiler\Instruction;

use Acidtumbleweed\Jetson\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Jetson\Compiler\ICompilerContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;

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
     * @param ICompilerContext $com
     * @param mixed|null $data
     * @return IInstruction|false
     */
    function OnBeginParse(ParsedElement $element, ICompilerContext $com, mixed $data = null): IInstruction|false;

    /**
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     */
    function OnBeginChildElement(ParsedElement $element, ICompilerContext $com): bool;

    /**
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return bool
     */
    function OnEndChildElement(ParsedElement $element, ICompilerContext $com): bool;

    /**
     * @param ParsedElement $element
     * @param ICompilerContext $com
     * @return IInstruction|bool
     */
    function OnEndParse(ParsedElement $element, ICompilerContext $com): IInstruction|bool;
}
