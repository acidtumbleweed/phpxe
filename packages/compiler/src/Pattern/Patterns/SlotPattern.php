<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\SlotInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <slot name="head">...</slot> directly inside a component invocation. The component's template renders it with
 * <children slot="head" />.
 */
final class SlotPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        if (!$ctx->OpenInstruction() instanceof ComponentInstruction)
            throw $ctx->Error('<slot> must be directly inside a component, e.g. <layout><slot name="head">...</slot></layout>', $element);
        if ($element->closure !== ElementClosure::Open)
            throw $ctx->Error('<slot> needs content and a closing </slot>', $element);

        return new SlotInstruction($ctx->NameAttribute($element, 'name', true));
    }
}
