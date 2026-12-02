<?php

namespace Acidtumbleweed\Phpxe\Tests\Fixtures;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\HtmlInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * A custom pattern registered from configuration: <shout text="hi" /> -> HI (computed at compile time).
 */
final class UpperPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        return new HtmlInstruction([strtoupper($element->Attribute('text')?->RawValue() ?? '')]);
    }
}
