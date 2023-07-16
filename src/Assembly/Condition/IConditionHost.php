<?php

namespace Acidtumbleweed\Jetson\Assembly\Condition;

/**
 * The primary interface for a condition host, an object that allows an assembly to check
 * the state of conditions set by views and components.
 */
interface IConditionHost
{
    /**
     * Sets the condition with the specified key. When set, the condition will evaluate to true.
     * @param string $key
     * @return void
     */
    function SetCondition(string $key): void;

    /**
     * Checks to see if the condition with the specified key has been evaluated.
     * @param string $key
     * @return bool
     */
    function Evaluate(string $key): bool;
}
