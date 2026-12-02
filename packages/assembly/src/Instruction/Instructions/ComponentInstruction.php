<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * An invocation of a component, e.g. <card title="[PostTitle]">...</card>. Its children are the markup between the
 * tags, rendered by <children /> in the component's template.
 */
final class ComponentInstruction extends InstructionArray implements IComponentAttributes
{
    use RestoresState;

    /**
     * @param int                   $component  Index into the owning assembly's component registry.
     * @param array<string, IInput> $attributes
     */
    public function __construct(
        private int $component,
        private array $attributes = []
    ) {}

    public function ComponentIndex(): int { return $this->component; }

    public function Process(Context $ctx): void
    {
        $ctx->RunComponent($this);
    }

    public function AttributeNames(): array
    {
        return array_map('strval', array_keys($this->attributes));
    }

    public function HasAttribute(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    public function GetAttribute(Context $ctx, string $name): ?IVariable
    {
        $input = $this->attributes[$name] ?? null;
        if ($input === null)
            return null;

        // Attribute values belong to the caller: resolve them outside of this component's own scope.
        return $ctx->ResolveInCallerScope($this, $input);
    }
}
