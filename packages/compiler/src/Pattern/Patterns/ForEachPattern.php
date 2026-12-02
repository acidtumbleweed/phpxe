<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ForEachInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <foreach collection="posts">
 */
final class ForEachPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): IInstruction
    {
        return new ForEachInstruction($ctx->RequireAttributeInput($element, 'collection'));
    }
}
