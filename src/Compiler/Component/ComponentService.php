<?php

namespace Acidtumbleweed\Jetson\Compiler\Component;

use Acidtumbleweed\Jetson\Assembly\Component\ComponentMetaData;
use Acidtumbleweed\Jetson\Assembly\Component\IComponentService;

/**
 * The component service is used by the compiler to
 */
final class ComponentService implements IComponentService
{
    /**
     * The global mapping of available components, as configured by the user.
     * @var ComponentMetaData[]
     */
    private array $registry = [];

    /**
     * @inheritDoc
     */
    function HasComponent(string $name): bool
    {
        return array_key_exists($name, $this->registry);
    }

    /**
     * @inheritDoc
     */
    function GetComponentMetaData(string $name): ComponentMetaData|false
    {
        if (!$this->HasComponent($name))
            return false;

        return $this->registry[$name];
    }

    /**
     * @inheritDoc
     */
    function RegisterComponentMetaData(string $name, string $class, false|string $pattern = false, bool $embed = false): bool
    {
        if ($this->HasComponent($name))
            return false;
        else
            $this->registry[$name] = new ComponentMetaData($name, $class, $pattern, $embed);

        return true;
    }
}
