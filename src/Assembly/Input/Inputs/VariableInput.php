<?php

namespace Acidtumbleweed\Jetson\Assembly\Input\Inputs;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;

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

    public static function __set_state(array $arr): object
    {
        return new VariableInput($arr['variable']);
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
    function GetValue(IAssemblyContext $asm): string|false
    {
        $var = $asm->Variables()->GetVariable($this->variable);

        if ($var === false)
            return false;

        return strval($var);
    }

    /**
     * @inheritDoc
     */
    function GetHandle(): string
    {
        return $this->variable;
    }
}
