<?php

namespace Acidtumbleweed\Phpxe\Parser\Node;

use Acidtumbleweed\Phpxe\Parser\Position;
use Acidtumbleweed\Phpxe\Parser\Value\IValue;
use Acidtumbleweed\Phpxe\Parser\Value\TextValue;

/**
 * A start tag, self-closing tag or end tag. The parser produces a flat stream; nesting is the compiler's job, because
 * HTML allows unclosed elements (<br>, <li>, <p>) that phpxe passes through untouched.
 */
final class ElementNode implements INode
{
    /** @var array<string, Attribute> Static-named attributes by name. */
    private array $byName = [];

    /**
     * @param Attribute[] $attributes In authored order.
     */
    public function __construct(
        public readonly IValue $name,
        public readonly ElementClosure $closure,
        public readonly array $attributes,
        private readonly Position $position,
        private readonly string $raw
    )
    {
        foreach ($attributes as $attribute)
            if ($attribute->IsStaticName())
                $this->byName[$attribute->Name()] ??= $attribute;
    }

    public function Position(): Position { return $this->position; }

    public function Raw(): string { return $this->raw; }

    public function Name(): string { return $this->name->Raw(); }

    public function HasStaticName(): bool { return $this->name instanceof TextValue; }

    public function HasAttribute(string $name): bool { return isset($this->byName[$name]); }

    public function Attribute(string $name): ?Attribute { return $this->byName[$name] ?? null; }

    /** True when neither the name nor any attribute contains an input. */
    public function IsStatic(): bool
    {
        if (!$this->HasStaticName())
            return false;
        foreach ($this->attributes as $attribute)
            if (!$attribute->IsStaticName() || !$attribute->IsStaticValue())
                return false;
        return true;
    }
}
