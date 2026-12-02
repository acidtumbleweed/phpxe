<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * Runtime record of one active component invocation, including its resolved attribute values.
 */
final class ComponentFrame implements IComponentAttributes
{
    /**
     * @param array<string, IVariable> $values Attribute values, resolved in the caller's scope.
     */
    public function __construct(
        public readonly ComponentInstruction $instruction,
        public readonly Assembly $assembly,
        public readonly int $scopeDepth,
        private readonly array $values
    ) {}

    public function AttributeNames(): array
    {
        return array_map('strval', array_keys($this->values));
    }

    public function HasAttribute(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function GetAttribute(Context $ctx, string $name): ?IVariable
    {
        return $this->values[$name] ?? null;
    }
}
