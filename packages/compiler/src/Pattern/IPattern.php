<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * Compiles a reserved element (if, foreach, ...) into an instruction. If the element has content, the instruction
 * must be an InstructionArray; the content is compiled into it until the matching end tag. A pattern may return
 * null when it only modifies the enclosing element (like <else />, via CompileContext::OpenInstruction()).
 * Register custom patterns under an element name in the compiler configuration.
 */
interface IPattern
{
    function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction;
}
