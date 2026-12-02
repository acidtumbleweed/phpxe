<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ChildrenInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <children /> or <children level="1" />
 */
final class ChildrenPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): IInstruction
    {
        $level = $element->Attribute('level');
        if ($level === null)
            return new ChildrenInstruction(0);

        if (!$level->IsStaticValue() || !ctype_digit($level->RawValue()))
            throw $ctx->Error('<children level="..."> must be a non-negative whole number', $element);

        return new ChildrenInstruction((int)$level->RawValue());
    }
}
