<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\VariableGroupInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <vars path="user/address">
 */
final class VarsPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): IInstruction
    {
        return new VariableGroupInstruction($ctx->RequireAttributeInput($element, 'path'));
    }
}
