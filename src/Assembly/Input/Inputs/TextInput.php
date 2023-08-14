<?php

namespace Acidtumbleweed\Jetson\Assembly\Input\Inputs;

use Acidtumbleweed\Jetson\Assembly\Input\IInputStatic;

/**
 * Text input is the most basic and common type, a simple static string.
 */
final class TextInput implements IInputStatic
{
    /**
     * @param string|null $text The text value representing this input.
     */
    public function __construct(
        private readonly ?string $text = null
    ) {}

    public static function __set_state(array $arr): object
    {
        return new TextInput($arr['text']);
    }

    /**
     * @inheritDoc
     */
    function IsValid(): bool
    {
        return !empty($this->text);
    }

    /**
     * @inheritDoc
     */
    function GetStatic(): string
    {
        return $this->text;
    }
}
