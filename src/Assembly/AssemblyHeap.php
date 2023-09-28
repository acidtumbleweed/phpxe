<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;
use Acidtumbleweed\Jetson\Assembly\Variable\VariableGroup;

/**
 * The Assembly Heap is responsible for managing all request-time variable
 * and condition states.
 */
final class AssemblyHeap implements IVariableGroup
{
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
        $heap->variables = $arr['variables'];
        return $heap;
    }

    /**
     * Retrieves this heap's root variable group.
     * @return IVariableGroup
     */
    public function Variables(): IVariableGroup
    {
        return $this->variables;
    }

    /**
     * @inheritDoc
     */
    public function HasVariable(int|string $key): bool
    {
        return $this->variables->HasVariable($key);
    }

    /**
     * @inheritDoc
     */
    public function GetVariable(int|string $key): IVariable|false
    {
        return $this->variables->GetVariable($key);
    }

    /**
     * @inheritDoc
     */
    public function SetVariable(int|string $key, IVariable $variable, bool $overwrite = false): bool
    {
        return $this->variables->SetVariable($key, $variable, $overwrite);
    }

    /**
     * @inheritDoc
     */
    public function HasGroup(int|string $key): bool
    {
        return $this->variables->HasGroup($key);
    }

    /**
     * @inheritDoc
     */
    public function AddGroup(int|string $key): IVariableGroup|false
    {
        return $this->variables->AddGroup($key);
    }

    /**
     * @inheritDoc
     */
    public function GetGroup(int|string $key): IVariableGroup|false
    {
        return $this->variables->GetGroup($key);
    }
}
