<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input\Factories;

use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\AttributeSpreadInput;
use Acidtumbleweed\Phpxe\Compiler\CompileException;
use Acidtumbleweed\Phpxe\Compiler\Input\IInputFactory;
use Acidtumbleweed\Phpxe\Compiler\Input\InputPosition;

/**
 * (*), (* - a, b), (a, b) in attribute position: <button (* - label)>
 */
final class AttributeSpreadInputFactory implements IInputFactory
{
    public function Create(string $handle, InputPosition $position): IInput
    {
        if ($position !== InputPosition::AttributeName)
            throw new CompileException("($handle) spreads component attributes onto an element, e.g. <button (*)>. To output a single attribute, use its variable: {name}");

        $handle = trim($handle);
        if (!str_starts_with($handle, '*'))
            return new AttributeSpreadInput(self::List($handle));

        $dash = strpos($handle, '-');
        return new AttributeSpreadInput(null, $dash === false ? [] : self::List(substr($handle, $dash + 1)));
    }

    private static function List(string $csv): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $csv)), fn($s) => $s !== ''));
    }
}
