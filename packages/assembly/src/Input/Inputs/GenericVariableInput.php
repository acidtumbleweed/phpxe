<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Input\IInputStatic;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * Text input is the most basic and common type, a simple static string.
 */
final class GenericVariableInput implements IInputStatic
{
    /**
     * @param IVariable $variable The variable represented by this static input.
     */
    public function __construct(
        private readonly IVariable $variable
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new GenericVariableInput($arr['variable']);
    }

    /**
     * @inheritDoc
     */
    public function GetStatic(): IVariable
    {
        return $this->variable;
    }
}
