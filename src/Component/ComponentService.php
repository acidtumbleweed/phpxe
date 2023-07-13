<?php

namespace Acidtumbleweed\Jetson\Component;

use Acidtumbleweed\Jetson\Assembly\Assembly;

/**
 * A singleton Component Service that provides component availability to the user.
 */
final class ComponentService implements IComponentService
{
    /**
     * The global singleton instance for the component service.
     * @var ComponentService|null
     */
    private static ?ComponentService $_Instance = null;

    /**
     * Private to enforce singleton access.
     */
    private function __construct() {}

    /**
     * Public static method to initialize the singleton instance and set up the data using a Jetson configuration.
     * @return bool
     */
    public static function Initialize(): bool
    {
        if (self::$_Instance != null)
        {
            return true;
        }

        self::$_Instance = new ComponentService();

        return true;
    }

    /**
     * Returns the singleton instance for the ComponentService.
     * @return ComponentService|null
     */
    public static function Instance(): ?ComponentService
    {
        return self::$_Instance;
    }

    /**
     * @inheritDoc
     */
    function HasType(string $name): bool
    {
        // TODO: Implement HasType() method.
        return false;
    }

    /**
     * @inheritDoc
     */
    function GetType(string $name): string|false
    {
        // TODO: Implement GetType() method.
        return false;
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
     * @throws \Exception
     */
    function GetAssembly(string $name): Assembly
    {
        // TODO: Implement GetAssembly() method.
        $potential = $this->_GetAssemblySafe($name);

        if ($potential === false)
            throw new \Exception("Acidtumbleweed\\Jetson\\Component\\ComponentService::GetAssembly(): Failed to retrieve the specified assembly - $name");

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
