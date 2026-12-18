<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Native\Runtime;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * An attribute whose name AND value both come from variables, as in <a {attr}="{url}">. The name is checked like any
 * name from a variable (AttributeNameInput) and, because only the page knows what the name turns out to be, the
 * value is checked as a URL when the name is a URL attribute (UrlInput::ATTRIBUTES), so <a {attr}="{url}"> with
 * attr = "href" is as safe as <a href="{url}">. Renders the whole name="value" pair.
 */
final class DynamicAttributeInput implements IInput
{
    use RestoresState;

    /**
     * @param IInput                   $name    The attribute's name.
     * @param array<int, string|IInput> $parts  The value in order: template text (already HTML) and inputs.
     * @param string                   $quote   The quote the template used around the value (" or ').
     * @param string                   $element The element's name when it is static ("object" checks its data=).
     */
    public function __construct(
        private IInput $name,
        private array $parts,
        private string $quote = '"',
        private string $element = ''
    ) {}

    public function Name(): IInput { return $this->name; }

    /** @return array<int, string|IInput> */
    public function Parts(): array { return $this->parts; }

    public function Quote(): string { return $this->quote; }

    public function Element(): string { return $this->element; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $name = AttributeNameInput::Check((string)$this->name->Resolve($ctx, $strict));
        $html = '';
        foreach ($this->parts as $part)
            $html .= is_string($part) ? $part : Variables::Escape($part->Resolve($ctx, $strict) ?? new StringVariable(''));
        return new HtmlVariable(Runtime::Attr($name, $html, $this->quote, $this->element));
    }
}
