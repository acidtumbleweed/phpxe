<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * An attribute name (or part of one) taken from a variable, as in <div {name}="1"> or <div data-{key}="1">, and the
 * keys of a {...map} spread. Only characters an attribute name may hold are written: anything with a space, a quote,
 * <, >, / or = stops the render, so a value can never add other attributes (onclick=...) or markup.
 */
final class AttributeNameInput implements IInput
{
    use RestoresState;

    public const PATTERN = '/^[^\s"\'<>\/=\x00-\x1F\x7F]*$/';

    public function __construct(
        private IInput $name
    ) {}

    public function Name(): IInput { return $this->name; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        return new StringVariable(self::Check((string)$this->name->Resolve($ctx, $strict)));
    }

    /** The name, or an AssemblyException when it isn't one. */
    public static function Check(string $name): string
    {
        if (!preg_match(self::PATTERN, $name))
            throw new AssemblyException('An attribute name can not contain spaces, quotes, <, >, / or =, got "' . $name . '".');
        return $name;
    }
}
