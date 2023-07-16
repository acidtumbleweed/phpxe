<?php

namespace Acidtumbleweed\Jetson\Compiler\Input;

/**
 * A variable input retrieves the value of a variable as its own.
 */
final class VariableInput implements IInput
{
    /**
     * @param string $variable The name of the variable to reference.
     */
    public function __construct(
        private readonly string $variable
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
        $var = $con->VariableGroup()->GetVariable($this->variable);

        if ($var === false)
            return false;

        return strval($con);
    }
}
