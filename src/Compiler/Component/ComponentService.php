<?php

namespace Acidtumbleweed\Jetson\Compiler\Component;

use Acidtumbleweed\Jetson\Assembly\Component\ComponentMetaData;
use ReflectionClass;
use ReflectionException;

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
     * Provides the interface for retrieving the source markup from components.
     * @var IComponentSource
     */
    private IComponentSource $componentSource;

    /**
     * Used to cache the markup for a given component so that it doesn't need to be manually retrieved.
     * @var array
     */
    private array $componentMarkup = [];

    /**
     * @inheritDoc
     */
    public function HasComponent(string $name): bool
    {
        return array_key_exists($name, $this->registry);
    }

    /**
     * @inheritDoc
     */
    public function GetComponentMetaData(string $name): ComponentMetaData|false
    {
        if (!$this->HasComponent($name))
            return false;

        return $this->registry[$name];
    }

    /**
     * @inheritDoc
     */
    public function RegisterComponentMetaData(string $name, string $class, false|string $pattern = false, bool $embed = false): bool
    {
        if ($this->HasComponent($name))
            return false;
        else
            $this->registry[$name] = new ComponentMetaData($name, $class, $pattern, $embed);

        return true;
    }

    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    public function RegisterComponentSource(string $componentSourceClass): bool
    {
        $refClass = new ReflectionClass($componentSourceClass);

        if (!$refClass->implementsInterface(IComponentSource::class))
        {
            unset($refClass);
            return false;
        }

        $instance = $refClass->newInstance();

        unset($refClass);

        if ($instance instanceof IComponentSource)
        {
            $this->componentSource = $instance;
            return true;
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function GetComponentSource(): IComponentSource
    {
        return $this->componentSource;
    }

    /**
     * @inheritDoc
     */
    public function GetComponentSourceMarkup(string $name): string|false
    {
        // We will cache off every component's source so that it doesn't need to be manually retrieved
        if (array_key_exists($name, $this->componentMarkup))
            return $this->componentMarkup[$name];

        if (!$this->HasComponent($name))
            return false;

        $meta = $this->GetComponentMetaData($name);

        if ($meta === false)
            return false;

        $markup = $this->componentSource->GetSource($meta);

        if ($markup === false)
            return false;

        $this->componentMarkup[$name] = $markup;

        return $markup;
    }
}
