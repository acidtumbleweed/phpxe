<?php

namespace Acidtumbleweed\Phpxe\Parser\Node;

use Acidtumbleweed\Phpxe\Parser\Value\EscapedValue;
use Acidtumbleweed\Phpxe\Parser\Value\IValue;
use Acidtumbleweed\Phpxe\Parser\Value\InputValue;
use Acidtumbleweed\Phpxe\Parser\Value\TextValue;

final class Attribute
{
    /**
     * @param IValue        $name
     * @param IValue[]|null $value Segments of the value, or null for a boolean attribute (<input disabled>).
     * @param string        $quote The quote character used, '' when unquoted.
     */
    public function __construct(
        public readonly IValue $name,
        public readonly ?array $value,
        public readonly string $quote = '"'
    ) {}

    public function IsStaticName(): bool { return $this->name instanceof TextValue; }

    public function Name(): string { return $this->name->Raw(); }

    public function IsBoolean(): bool { return $this->value === null; }

    /** True when the value contains no inputs (nor escapes, which aren't output as written). */
    public function IsStaticValue(): bool
    {
        foreach ($this->value ?? [] as $segment)
            if ($segment instanceof InputValue || $segment instanceof EscapedValue)
                return false;
        return true;
    }

    /** The value exactly as authored (without quotes). */
    public function RawValue(): string
    {
        return implode('', array_map(fn(IValue $v) => $v->Raw(), $this->value ?? []));
    }
}
