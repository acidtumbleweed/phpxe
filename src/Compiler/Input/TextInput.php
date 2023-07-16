<?php

namespace Acidtumbleweed\Jetson\Compiler\Input;

/**
 * Text input is the most basic and common type, a simple static string.
 */
final class TextInput implements IInput
{
    /**
     * @param string|null $text The text value representing this input.
     */
    public function __construct(
        private readonly ?string $text = null
    ) {}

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
    function GetValue(IInputContext $con): string|false
    {
        return $this->IsValid() ? $this->text : false;
    }
}
