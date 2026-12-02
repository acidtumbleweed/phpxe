<?php

namespace Acidtumbleweed\Phpxe\Parser\Node;

use Acidtumbleweed\Phpxe\Parser\Position;
use Acidtumbleweed\Phpxe\Parser\Value\IValue;
use Acidtumbleweed\Phpxe\Parser\Value\TextValue;

/**
 * Source between elements. Ordinary text may contain inputs ("Hello {name}"); comments, doctypes and
 * <script>/<style> content are raw and never contain inputs.
 */
final class TextNode implements INode
{
    /** @var IValue[] */
    public readonly array $segments;

    /**
     * @param IValue[]|null $segments The text split into literal text and inputs; null for raw text.
     */
    public function __construct(
        public readonly string $text,
        private readonly Position $position,
        ?array $segments = null,
        public readonly bool $raw = false
    )
    {
        $this->segments = $segments ?? [new TextValue($text)];
    }

    public function Position(): Position { return $this->position; }

    public function Raw(): string { return $this->text; }
}
