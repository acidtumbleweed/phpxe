<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * <children /> inside a component template renders the markup authored between the component's tags.
 * level="1" renders the children of the component one level further out, and so on.
 */
final class ChildrenInstruction implements IInstruction
{
    use RestoresState;

    public function __construct(
        private int $level = 0
    ) {}

    public function Process(Context $ctx): void
    {
        $ctx->RenderChildren($this->level);
    }
}
