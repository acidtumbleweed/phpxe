<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Native\Runtime;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * {...map} in an element's attribute list: writes each key/value of a map as an HTML attribute.
 *
 *   <button {...attributes}>   every attribute of the current component
 *   <button {...rest}>         those the component's template doesn't use by name
 *   <input {...field[html]}>   any array or object
 *
 * true renders a bare attribute (disabled), false and null are left out, lists are joined with spaces. A key that isn't
 * a plain attribute name (a space, a quote, <, >, / or =) stops the render, so a map can never add markup.
 */
final class SpreadInput implements IInput
{
    use RestoresState;

    /**
     * @param string[] $exclusions Keys to leave out.
     */
    public function __construct(
        private VariableInput $source,
        private array $exclusions = []
    ) {}

    public function Source(): VariableInput { return $this->source; }

    /** @return string[] */
    public function Exclusions(): array { return $this->exclusions; }

    public function Exclude(array $names): void
    {
        $this->exclusions = array_values(array_unique(array_merge($this->exclusions, $names)));
    }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $variable = $this->source->Resolve($ctx, false);
        if ($variable === null)
        {
            if ($this->source->Name() === 'attributes')
                throw new AssemblyException('{...rest} and {...attributes} can only be used inside a component template.');
            return $this->source->Resolve($ctx, $strict);
        }

        $map = $variable->GetValue();
        if (!is_iterable($map) && !is_object($map))
            throw new AssemblyException("{...{$this->source->Name()}} must be an array or object to spread as attributes.");

        $parts = [];
        foreach ($map as $name => $value)
        {
            if (!is_string($name) || $name === '' || in_array($name, $this->exclusions, true))
                continue;
            AttributeNameInput::Check($name);

            $value = Variables::From($value);
            $raw = $value->GetValue();
            if ($raw === false || $raw === null)
                continue;
            if ($raw !== true && in_array(strtolower($name), UrlInput::ATTRIBUTES, true) && !Runtime::IsSafeUrl(Variables::Escape($value), true))
                $value = new StringVariable(Runtime::UNSAFE_URL);

            $parts[] = $raw === true
                ? htmlspecialchars($name, ENT_QUOTES)
                : htmlspecialchars($name, ENT_QUOTES) . '="' . Variables::Escape($value) . '"';
        }

        // Includes its own leading space, so an empty spread leaves no gap: <input{...rest}> -> <input>.
        return new HtmlVariable($parts === [] ? '' : ' ' . implode(' ', $parts));
    }
}
