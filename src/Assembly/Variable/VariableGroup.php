<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable;

/**
 * A variable group is an object that represents a tree of variables and groups
 * that may define a complex structure.
 */
final class VariableGroup implements IVariableGroup
{
    /**
     * @var VariableGroup[]
     */
    private array $groups = [];

    /**
     * @var IVariable[]
     */
    private array $variables = [];

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        $group = new VariableGroup();
        $group->groups = $arr['groups'];
        $group->variables = $arr['variables'];
        return $group;
    }

    /**
     * @inheritDoc
     */
    public function HasVariable(string|int $key): bool
    {
        return array_key_exists($key, $this->variables);
    }

    /**
     * @inheritDoc
     */
    public function GetVariable(string|int $key): IVariable|false
    {
        if (!$this->HasVariable($key))
            return false;

        return $this->variables[$key];
    }

    /**
     * @inheritDoc
     */
    public function SetVariable(string|int $key, IVariable $variable, bool $overwrite = false): bool
    {
        if ($overwrite && $this->HasVariable($key))
            return false;

        $this->variables[$key] = $variable;

        return true;
    }

    /**
     * @inheritDoc
     */
    public function HasGroup(string|int $key): bool
    {
        return array_key_exists($key, $this->groups);
    }

    /**
     * @inheritDoc
     */
    public function AddGroup(string|int $key): IVariableGroup|false
    {
        if ($this->HasGroup($key))
            return $this->groups[$key];

        $group = new VariableGroup();

        $this->groups[$key] = $group;

        return $group;
    }

    /**
     * @inheritDoc
     */
    public function GetGroup(string|int $key): IVariableGroup|false
    {
        if (!$this->HasGroup($key))
            return false;

        return $this->groups[$key];
    }
}
