<?php

namespace Acidtumbleweed\Jetson\Assembly;

/**
 * The Assembly Heap is responsible for managing all request-time variable
 * and condition states.
 */
final class AssemblyHeap implements IConditionHost
{
    /**
     * Conditions are set by views and components at request time, here we store them.
     * @var array
     */
    private array $_conditions = [];

    /**
     * @inheritDoc
     */
    function SetCondition(string $key): void
    {
        $this->_conditions[$key] = true;
    }

    /**
     * @inheritDoc
     */
    function Evaluate(string $key): bool
    {
        return array_key_exists($key, $this->_conditions);
    }
}