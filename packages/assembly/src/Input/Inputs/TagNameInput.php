<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;

/**
 * An element name taken from a variable, as in <{tag} class="title">. Only a plain tag name is written
 * (h2, section, my-widget); anything else (spaces, quotes, "h2 onclick=...") stops the render, so a value can never
 * add attributes or markup through the tag name.
 */
final class TagNameInput implements IInput
{
    use RestoresState;

    public const PATTERN = '/^[A-Za-z][A-Za-z0-9]*(-[A-Za-z0-9]+)*$/';

    public function __construct(
        private IInput $name
    ) {}

    public function Name(): IInput { return $this->name; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        return new StringVariable(self::Check((string)$this->name->Resolve($ctx, $strict)));
    }

    /** The tag name, or an AssemblyException when the value isn't one. */
    public static function Check(string $tag): string
    {
        if (!preg_match(self::PATTERN, $tag))
            throw new AssemblyException('<{...}> needs a tag name such as "h2" or "section", got "' . $tag . '".');
        return $tag;
    }
}
