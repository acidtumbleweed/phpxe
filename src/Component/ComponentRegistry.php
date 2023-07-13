<?php

namespace Acidtumbleweed\Jetson\Component;

use Exception;
use ReflectionClass;

/**
 * The primary component registry object that is associated
 * with every assembly, as this registry is what allows the compiler
 * to maintain references to only the components we care about and
 * thus, reduce the need to load in configurations on user requests.
 */
class ComponentRegistry implements IComponentRegistry
{
    /**
     * Maintains our registry of component instances.
     * @var array|null
     */
    private ?array $_components = null;

    /**
     * Maintains a name=>index association so that we can convert
     * between either.
     * @var array
     */
    private array $_componentMap = [];

    public static function __set_state($arr)
    {
        $inst = new ComponentRegistry();;
        $inst->_components = $arr['_components'];
        $inst->_componentMap = $arr['_componentMap'];
        return $inst;
    }

    /**
     * @inheritDoc
     */
    function HasComponent(string $name): bool
    {
        return array_key_exists($name, $this->_componentMap);
    }

    /**
     * @inheritDoc
     */
    function PushComponent(IComponentService $componentService, string $name): int|false
    {
        // If this component is already registered, just return its index
        if ($this->HasComponent($name))
        {
            return $this->ComponentIndex($name);
        }

        // Request the component's type from the component service
        $type = $componentService->GetType($name);

        // If this component doesn't exist in the component service, something bad has happened
        if ($type === false)
        {
            return false;
        }

        // Since it doesn't exist already, attempt to find and create an instance
        $potential = $this->_InstantiateComponent($type);

        // Verify its type, which validates the result
        if ($potential instanceof IComponent)
        {
            // Create our array first if needed
            if ($this->_components == null)
            {
                $this->_components = [];
            }

            // cache off the index since it will always be at the old end
            $index = count($this->_components);

            // Update the array and mapping
            $this->_components []= $potential;
            $this->_componentMap[$name] = $index;

            return $index;
        }

        // Something went wrong
        return false;
    }

    /**
     * @inheritDoc
     */
    function ComponentIndex(string $name): int|false
    {
        if ($this->_components == null || !array_key_exists($name, $this->_componentMap))
        {
            return false;
        }

        $index = $this->_componentMap[$name];

        if (!is_int($index) || $index >= count($this->_components))
        {
            return false;
        }

        return $index;
    }

    /**
     * @inheritDoc
     */
    function ComponentAtIndex(int $index): IComponent|false
    {
        if ($index >= count($this->_components))
        {
            return false;
        }

        return $this->_components[$index];
    }

    /**
     * Attempts to instantiate a component given its full type name. Returns a
     * component instance if it exists or false otherwise.
     * @param string $type
     * @return IComponent|false
     */
    private function _InstantiateComponent(string $type): IComponent|false
    {
        try
        {
            $class = new ReflectionClass($type);

            if (!$class->implementsInterface(IComponent::class))
            {
                return false;
            }

            $instance = $class->newInstance();

            unset($class);

            if ($instance instanceof IComponent)
            {
                return $instance;
            }

            unset($instance);
        }
        catch (Exception $ex)
        {
            // We failed to create a reflection class for the specified type
            return false;
        }

        return false;
    }
}
