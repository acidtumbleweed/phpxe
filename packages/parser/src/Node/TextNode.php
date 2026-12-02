<?php

namespace Acidtumbleweed\Phpxe\Parser\Node;

use Acidtumbleweed\Phpxe\Parser\Position;

/**
 * Literal source between elements, including comments, doctypes and raw <script>/<style> content.
 */
final class TextNode implements INode
{
    public function __construct(
        public readonly string $text,
        private readonly Position $position
    ) {}

    public function Position(): Position { return $this->position; }

    public function Raw(): string { return $this->text; }
}
