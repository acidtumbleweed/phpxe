<?php

namespace Acidtumbleweed\Jetson\Assembly\Input;

/**
 * An input represents various methods to get a string that represent an object.
 * Examples:
 * text - This is just plain text
 * :name - Accesses the current table on the stack and pulls the value from the specified column
 * [variable] - Retrieves the value of a variable
 */
interface IInput
{
    /*  Used strictly for enforcing types  */
}
