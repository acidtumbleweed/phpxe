<?php

namespace Acidtumbleweed\PhpxeBulma;

use Acidtumbleweed\Phpxe\Assembly\Component\Component;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Phpxe\Assembly\Component\IConsumesAttributes;
use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * Turns Bulma modifier attributes into Bulma's is-* classes, available to templates as {is}:
 *
 *   <bulma-button color="primary" size="large" rounded outlined>  ->  {is} = "is-primary is-large is-rounded is-outlined"
 *
 * Shared by every Bulma component. Its attributes are consumed, so templates' {...rest} never repeats them.
 */
class Modifiers extends Component implements IConsumesAttributes
{
    /** Attributes whose value becomes is-<value>. */
    public const VALUES = ['color', 'size', 'ratio', 'width'];

    /** Boolean attributes that become is-<name>. */
    public const FLAGS = [
        'outlined', 'rounded', 'light', 'dark', 'inverted', 'fullwidth', 'loading', 'static', 'selected', 'active',
        'focused', 'hovered', 'fluid', 'centered', 'vcentered', 'multiline', 'gapless', 'mobile', 'narrow', 'striped',
        'hoverable', 'bordered', 'boxed', 'toggle', 'toggle-rounded', 'right', 'max-desktop', 'max-widescreen',
        'fullheight', 'halfheight', 'spaced', 'transparent', 'fixed-top', 'small', 'medium', 'large',
    ];

    public static function ConsumedAttributes(): array
    {
        return [...self::VALUES, ...self::FLAGS];
    }

    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        $classes = [];
        foreach (self::VALUES as $name)
        {
            $value = $attributes->GetAttribute($ctx, $name);
            if ($value !== null && (string)$value !== '')
                $classes[] = 'is-' . $value;
        }
        foreach (self::FLAGS as $name)
            if ($attributes->GetAttribute($ctx, $name)?->IsTruthy())
                $classes[] = 'is-' . $name;

        $ctx->Set('is', implode(' ', $classes));
        return true;
    }
}
