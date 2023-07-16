<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable;

/**
 * The primary interface for the Variable Host, which is an object that manages key
 * pieces of data that are used within the assembly and likely displayed.
 */
interface IVariableGroup
{
    /**
     * Checks to see if the host contains a variable with the specified key.
     * @param int|string $key
     * @return bool
     */
    function HasVariable(int|string $key): bool;

    /**
     * Attempts to retrieve a variable with the specified key from the variable host.
     * @param int|string $key
     * @return IVariable|false
     */
    function GetVariable(int|string $key): IVariable|false;

    /**
     * Attempts to store a variable with the specified key and value. This will ial if overwriting is
     * false and the variable exists.
     * @param int|string $key
     * @param IVariable $variable
     * @param bool $overwrite
     * @return bool
     */
    function SetVariable(int|string $key, IVariable $variable, bool $overwrite = false): bool;

    /**
     * Checks to see if this group contains a child group with the specified key.
     * @param string|int $key
     * @return bool
     */
    function HasGroup(string|int $key): bool;

    /**
     * Adds a child group to this one with the specified key.
     * @param string|int $key
     * @return VariableGroup|false
     */
    function AddGroup(string|int $key): IVariableGroup|false;

    /**
     * Attempts to retrieve the group with the specified key from this group.
     * @param string|int $key
     * @return VariableGroup|false
     */
    function GetGroup(string|int $key): IVariableGroup|false;
}
