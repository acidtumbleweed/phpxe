<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * An invocation of a component, e.g. <card title="{post[title]}">...</card>. The markup between the tags is its
 * children (rendered by <children />); <slot name="x"> blocks among them are named content (<children slot="x" />).
 */
final class ComponentInstruction extends InstructionArray
{
    use RestoresState;

    /** @var array<string, SlotInstruction> */
    private array $slots = [];

    /**
     * @param int                   $component  Index into the owning assembly's component registry.
     * @param array<string, IInput> $attributes
     */
    public function __construct(
        private int $component,
        private array $attributes = []
    ) {}

    public function ComponentIndex(): int { return $this->component; }

    /** @return array<string, IInput> */
    public function AttributeInputs(): array { return $this->attributes; }

    public function AppendChild(IInstruction $instruction): void
    {
        if ($instruction instanceof SlotInstruction)
            $this->slots[$instruction->Name()] = $instruction;
        else
            parent::AppendChild($instruction);
    }

    /** @return array<string, SlotInstruction> */
    public function Slots(): array { return $this->slots; }

    /** @return IInstruction[] */
    public function Slot(string $name): array
    {
        return isset($this->slots[$name]) ? $this->slots[$name]->Children() : [];
    }

    public function Process(Context $ctx): void
    {
        $ctx->RunComponent($this);
    }
}
