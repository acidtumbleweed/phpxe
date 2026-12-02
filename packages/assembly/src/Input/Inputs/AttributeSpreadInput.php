<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;

/**
 * <button (*)>, <button (* - label, icon)>, <button (type, disabled)> inside a component template: writes the
 * current component's attributes as HTML attributes. true renders as a bare attribute, false/null are omitted.
 */
final class AttributeSpreadInput implements IInput
{
    use RestoresState;

    /**
     * @param string[]|null $names      The attributes to write, or null for all of them.
     * @param string[]      $exclusions Attributes to skip when $names is null.
     */
    public function __construct(
        private ?array $names = null,
        private array $exclusions = []
    ) {}

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $frame = $ctx->Frame();
        if ($frame === null)
            return null;

        $attributes = $frame;
        $names = $this->names ?? array_values(array_diff($attributes->AttributeNames(), $this->exclusions));

        $parts = [];
        foreach ($names as $name)
        {
            $value = $attributes->GetAttribute($ctx, $name);
            if ($value === null || $value->GetValue() === false || $value->GetValue() === null)
                continue;

            $parts[] = $value->GetValue() === true
                ? htmlspecialchars($name, ENT_QUOTES)
                : htmlspecialchars($name, ENT_QUOTES) . '="' . Variables::Escape($value) . '"';
        }

        return new HtmlVariable(implode(' ', $parts));
    }
}
