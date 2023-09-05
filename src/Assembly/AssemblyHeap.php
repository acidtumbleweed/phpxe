<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Assembly\Condition\IConditionMap;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;
use Acidtumbleweed\Jetson\Assembly\Variable\VariableGroup;

/**
 * The Assembly Heap is responsible for managing all request-time variable
 * and condition states.
 */
final class AssemblyHeap implements IConditionMap, IVariableGroup
{
    /**
     * Condition are set by views and components at request time, here we store them.
     * @var array
     */
    private array $conditions = [];

    /**
     * The root variable group & container of variable for an assembly instance.
     * @var VariableGroup
     */
    private VariableGroup $variables;

    /**
     * @param bool $internal If this is not an internal creation, the variables will be created manually otherwise
     * they will be supplied.
     */
    public function __construct(bool $internal = false)
    {
        if (!$internal)
            $this->variables = new VariableGroup();
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        $heap = new AssemblyHeap();
        $heap->conditions   = $arr['conditions'];
        $heap->variables    = $arr['variables'];
        return $heap;
    }

    /**
     * @inheritDoc
     */
    function SetCondition(string $key): void
    {
        $this->conditions[$key] = true;
    }

    /**
     * @inheritDoc
     */
    function Evaluate(string $key): bool
    {
        return array_key_exists($key, $this->conditions);
    }

    /**
     * Retrieves this heap's root variable group.
     * @return IVariableGroup
     */
    function Variables(): IVariableGroup
    {
        return $this->variables;
    }

    /**
     * @inheritDoc
     */
    function HasVariable(int|string $key): bool
    {
        return $this->variables->HasVariable($key);
    }

    /**
     * @inheritDoc
     */
    function GetVariable(int|string $key): IVariable|false
    {
        return $this->variables->GetVariable($key);
    }

    /**
     * @inheritDoc
     */
    function SetVariable(int|string $key, IVariable $variable, bool $overwrite = false): bool
    {
        return $this->variables->SetVariable($key, $variable, $overwrite);
    }

    /**
     * @inheritDoc
     */
    function HasGroup(int|string $key): bool
    {
        return $this->variables->HasGroup($key);
    }

    /**
     * @inheritDoc
     */
    function AddGroup(int|string $key): IVariableGroup|false
    {
        return $this->variables->AddGroup($key);
    }

    /**
     * @inheritDoc
     */
    function GetGroup(int|string $key): IVariableGroup|false
    {
        return $this->variables->GetGroup($key);
    }
}
