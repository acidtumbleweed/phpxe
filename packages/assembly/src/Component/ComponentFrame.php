<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

/**
 * Runtime record of one active component invocation, including its resolved attribute values.
 *
 * An interpreted caller provides its ComponentInstruction (children and slots are instructions); a natively compiled
 * caller provides its children and slots as closures instead.
 */
final class ComponentFrame implements IComponentAttributes
{
    /**
     * @param array<string, mixed>     $values   Attribute values (IVariables or raw values), resolved in the caller's scope.
     * @param array<string, \Closure> $slots
     */
    public function __construct(
        public readonly ?ComponentInstruction $instruction,
        public readonly Assembly $assembly,
        public readonly int $scopeDepth,
        public readonly array $values,
        public readonly ?\Closure $children = null,
        public readonly array $slots = []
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
        return isset($this->values[$name]) ? Variables::From($this->values[$name]) : null;
    }
}
