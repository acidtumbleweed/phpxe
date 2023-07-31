<?php

namespace Acidtumbleweed\Jetson\Shared\Input;

/**
 * Dynamic inputs require a query into the Input Context to retrieve specific data
 * to represent it.
 */
interface IInputDynamic extends IInput
{
    /**
     * The handle represents the unique "thing" being requested by this dynamic input.
     * @return string
     */
    function GetHandle(): string;

    /**
     * Returns the value for this input (queried through the input context) or false if an error occurs.
     * @param IInputContext $con
     * @return string|false
     */
    function GetValue(IInputContext $con): string|false;
}