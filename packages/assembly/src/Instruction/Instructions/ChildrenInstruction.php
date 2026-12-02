<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * Inside a component template: <children /> renders the markup authored between the component's tags,
 * <children slot="head" /> renders a named <slot>, and level="1" reaches one component further out.
 */
final class ChildrenInstruction implements IInstruction
{
    use RestoresState;

    public function __construct(
        private int $level = 0,
        private ?string $slot = null
    ) {}

    public function Level(): int { return $this->level; }

    public function SlotName(): ?string { return $this->slot; }

    public function Process(Context $ctx): void
    {
        $ctx->RenderChildren($this->level, $this->slot);
    }
}
