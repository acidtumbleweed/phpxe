<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\IfInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <elseif cond="..." /> inside an <if>; takes the same attributes as <if>.
 */
final class ElseIfPattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        $if = $ctx->OpenInstruction();
        if (!$if instanceof IfInstruction)
            throw $ctx->Error('<elseif /> must be directly inside an <if>', $element);
        if ($element->closure !== ElementClosure::SelfClosing)
            throw $ctx->Error('<elseif> separates branches and must be written as <elseif cond="..." />', $element);
        if ($if->HasElse())
            throw $ctx->Error('<elseif /> can not follow <else />', $element);

        $if->AddElseIf(IfPattern::Condition($element, $ctx));
        return null;
    }
}
