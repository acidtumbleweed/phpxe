<?php

namespace Acidtumbleweed\Jetson\Compiler\Input;

/**
 * An input represents various methods to get a string that represent an object.
 * Examples:
 * text - This is just plain text
 * :name - Accesses the current table on the stack and pulls the value from the specified column
 * [variable] - Retrieves the value of a variable
 */
interface IInput
{
    /**
     * Checks to see if the underlying value is valid.
     * @return bool
     */
    function IsValid(): bool;

    /**
     * Returns the value for this input or false if an error occurs.
     * @param IInputContext $con
     * @return string|false
     */
    function GetValue(IInputContext $con): string|false;
}
