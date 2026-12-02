<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input\Factories;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\ComponentAttributeInput;
use Acidtumbleweed\Phpxe\Compiler\Input\IInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\InputPosition;

/**
 * (title), (a, b), (*), (* - a, b)
 */
final class ComponentAttributeInputFactory implements IInputFactory
{
    public function Create(string $handle, InputPosition $position): IInput
    {
        $handle = trim($handle);
        $includeName = $position === InputPosition::AttributeName;

        if (str_starts_with($handle, '*'))
        {
            $exclusions = [];
            $dash = strpos($handle, '-');
            if ($dash !== false)
                $exclusions = self::List(substr($handle, $dash + 1));
            return new ComponentAttributeInput(null, $exclusions, $includeName);
        }

        return new ComponentAttributeInput(self::List($handle), [], $includeName);
    }

    private static function List(string $csv): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $csv)), fn($s) => $s !== ''));
    }
}
