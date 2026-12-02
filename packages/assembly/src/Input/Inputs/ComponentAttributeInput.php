<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * (name), (a, b), (*) or (* - a, b) - attributes authored on the current component invocation.
 *
 * In attribute-name position (<button (*)>) it renders name="value" pairs; anywhere else it renders just the values.
 * Attributes that were not authored are skipped, so they never fail a render.
 */
final class ComponentAttributeInput implements IInput
{
    use RestoresState;

    /**
     * @param string[]|null $names      The attributes to read, or null for all of them.
     * @param string[]      $exclusions Attributes to skip when $names is null.
     * @param bool          $includeName Render name="value" pairs instead of bare values.
     */
    public function __construct(
        private ?array $names,
        private array $exclusions = [],
        private bool $includeName = false
    ) {}

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $frame = $ctx->Frame();
        if ($frame === null)
            return null;

        $attributes = $frame->instruction;
        $names = $this->names ?? array_values(array_diff($attributes->AttributeNames(), $this->exclusions));

        // A single attribute used as a value keeps its type (so (count) can feed <if> or is_at).
        if (!$this->includeName && count($names) === 1)
            return $attributes->GetAttribute($ctx, $names[0]);

        $parts = [];
        foreach ($names as $name)
        {
            $value = $attributes->GetAttribute($ctx, $name);
            if ($value === null)
                continue;

            if (!$this->includeName)
                $parts[] = (string)$value;
            elseif ($value->GetValue() === true)
                $parts[] = htmlspecialchars($name, ENT_QUOTES);
            elseif ($value->GetValue() !== false)
                $parts[] = htmlspecialchars($name, ENT_QUOTES) . '="' . Variables::Escape($value) . '"';
        }

        return $this->includeName ? new HtmlVariable(implode(' ', $parts)) : new StringVariable(implode(' ', $parts));
    }
}
