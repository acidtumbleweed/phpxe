<?php

namespace Acidtumbleweed\Phpxe\Compiler\Pattern\Patterns;

use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ForEachInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\IfInstruction;
use Acidtumbleweed\Phpxe\Compiler\CompileContext;
use Acidtumbleweed\Phpxe\Compiler\Pattern\IPattern;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;

/**
 * <else /> inside an <if> (no branch matched) or a <foreach> (nothing to loop over).
 */
final class ElsePattern implements IPattern
{
    public function Compile(ElementNode $element, CompileContext $ctx): ?IInstruction
    {
        $open = $ctx->OpenInstruction();
        if (!$open instanceof IfInstruction && !$open instanceof ForEachInstruction)
            throw $ctx->Error('<else /> must be directly inside an <if> or <foreach>', $element);
        if ($element->closure !== ElementClosure::SelfClosing)
            throw $ctx->Error('<else> separates branches and must be written as <else />', $element);
        if ($open->HasElse())
            throw $ctx->Error('Only one <else /> is allowed here', $element);

        $open->AddElse();
        return null;
    }
}
