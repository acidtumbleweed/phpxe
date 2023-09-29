<?php

namespace Acidtumbleweed\Jetson\Assembly\Input\Inputs;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;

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
final class NamedVariableInput implements IInputDynamic
{
    /**
     * @param IntVariable|StringVariable $handle
     */
    public function __construct(
        private readonly IntVariable|StringVariable $handle
    ) { }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new NamedVariableInput($arr['handle']);
    }

    /**
     * @inheritDoc
     */
    public function GetHandle(): IVariable
    {
        return $this->handle;
    }

    /**
     * @inheritDoc
     */
    public function GetValue(IAssemblyContext $asm): IVariable|false
    {
        //echo '<pre>'; print_r($this->handle); echo '</pre>';

        $var = $this->handle->GetValue();

        if (!(is_integer($var) || is_string($var)))
            return false;

        $vars = $asm->Variables();

        $var = $vars->GetVariable($var);

        if ($var === false)
            return false;

        return $var;
    }
}
