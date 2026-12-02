<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ChildrenInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <children />, <children slot="head" />, <children level="1" />
 */
final class ChildrenPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        if ($element->closure !== ElementClosure::SelfClosing)
            throw $ctx->Error('<children> can not have content; write it as <children />', $element);

        $level = 0;
        $attribute = $element->Attribute('level');
        if ($attribute !== null)
        {
            if (!$attribute->IsStaticValue() || !ctype_digit($attribute->RawValue()))
                throw $ctx->Error('<children level="..."> must be a non-negative whole number', $element);
            $level = (int)$attribute->RawValue();
        }

        return new ChildrenInstruction($level, $ctx->NameAttribute($element, 'slot', false));
    }
}
