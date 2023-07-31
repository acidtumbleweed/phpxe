<?php

namespace Acidtumbleweed\Jetson\Shared\Input\Inputs;

use Acidtumbleweed\Jetson\Shared\Input\IInputContext;
use Acidtumbleweed\Jetson\Shared\Input\IInputDynamic;

/**
 * A variable input retrieves the value of a variable as its own.
 * Example usage:
 *  <p :VariableName:=:VariableValue:>
 *      Using an input as a variable name & value.
 *  </p>
 *
 *  <p class="default" class+=:el_class:>
 *      Using an input for the appended value of a static attribute.
 *  </p>
 *
 *  <:el_type: class+=:el_class_default:>
 *      Using an input for a custom element type
 *  </:el_type:>
 *
 *  <:col_type: class+=:col_class:>
 *      <p><:first:/> <:last:/></p>
 *      You can also just display them like so.
 *  </:col_type:>
 */
final class VariableInput implements IInputDynamic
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

    /**
     * @inheritDoc
     */
    function GetHandle(): string
    {
        return $this->variable;
    }
}
