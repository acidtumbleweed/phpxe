<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ForEachInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <foreach collection="{posts}" as="post"> or <foreach collection="{user[tags]}" as="tag" key="i">
 */
final class ForEachPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        if ($element->closure !== ElementClosure::Open)
            throw $ctx->Error('<foreach> needs content and a closing </foreach>', $element);

        $collection = $ctx->VariableAttributeInput($element, 'collection', '<foreach collection="{posts}" as="post">');
        $as = $ctx->NameAttribute($element, 'as', true);
        $key = $ctx->NameAttribute($element, 'key', false);

        return new ForEachInstruction($collection, $as, $key);
    }
}
