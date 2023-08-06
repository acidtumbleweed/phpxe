<?php

namespace Acidtumbleweed\Jetson\Shared\Component;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Exception;

/**
 * A singleton Component Service that provides component availability to the user.
 */
final class ComponentService implements IComponentService
{
    private array $types = [];

    /**
     * @inheritDoc
     */
    function HasType(string $name): bool
    {
        return array_key_exists($name, $this->types);
    }

    /**
     * @inheritDoc
     */
    function GetType(string $name): string|false
    {
        if (!$this->HasType($name)) return false;

        return $this->types[$name];
    }

    /**
     * @inheritDoc
     */
    function Register(string $name, string $type): bool
    {
        if (!class_exists($type)) return false;

        $this->types[$name] = $type;

        return true;
    }

    /**
     * @inheritDoc
     */
    function HasAssembly(string $name): bool
    {
        // TODO: Implement HasAssembly() method.
        return false;
    }

    /**
     * @inheritDoc
     */
    function SetAssembly(string $name, Assembly $asm): bool
    {
        // TODO: Implement SetAssembly() method.
        return false;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function GetAssembly(string $name): Assembly
    {
        // TODO: Implement GetAssembly() method.
        $potential = $this->_GetAssemblySafe($name);

        if ($potential === false)
            throw new Exception("Acidtumbleweed\\Jetson\\Component\\ComponentService::GetAssembly(): Failed to retrieve the specified assembly - $name");

        return $potential;
    }

    /**
     * Attempts to retrieve the assembly for a component with a given name or fails.
     * @param string $name
     * @return Assembly|false
     */
    private function _GetAssemblySafe(string $name): Assembly|false
    {
        return false;
    }
}
