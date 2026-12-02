<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\IfInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <if cond="[LoggedIn]">, <if not cond="LoggedIn"> (a bare name is shorthand for the variable [LoggedIn]).
 */
final class IfPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): IInstruction
    {
        return new IfInstruction($ctx->NameOrInput($element, 'cond'), $element->HasAttribute('not'));
    }
}
