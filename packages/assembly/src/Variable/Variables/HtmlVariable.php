<?php

namespace Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

/**
 * Trusted markup. Unlike every other variable type, it is written to the page without HTML escaping.
 * Only use it for markup you produced or sanitized yourself.
 */
final class HtmlVariable extends ScalarVariable
{
    public function __construct(?string $html = null)
    {
        $this->value = $html;
    }

    public function GetValue(): ?string { return $this->value; }

    public function IsTruthy(): bool { return $this->value !== null && $this->value !== ''; }
}
