<?php

namespace Acidtumbleweed\Jetson\Assembly\Component;

/**
 * Represents the data that defines a component and how it should behave when used by a Jetson instance.
 */
final class ComponentMetaData
{
    public function __construct(
        private readonly string $name,
        private readonly string $class,
        private readonly string|false $pattern = false,
        private readonly bool $embedded = false
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new ComponentMetaData(
            $arr['name'],
            $arr['class'],
            $arr['pattern'],
            $arr['embedded'],
        );
    }

    /**
     * Returns the unique name that is used to identify a component in markup.
     * @return string
     */
    public function GetName(): string
    {
        return $this->name;
    }

    /**
     * Returns the IComponent class used to represent this component, invoked at request time.
     * @return string
     */
    public function GetClass(): string
    {
        return $this->class;
    }

    /**
     * Checks to see if a pattern is supported by this component.
     * @return bool
     */
    public function HasPattern(): bool
    {
        return $this->pattern !== false;
    }

    /**
     * Returns the pattern used by this component.
     * @return string|false
     */
    public function GetPattern(): string|false
    {
        return $this->pattern;
    }

    /**
     * Checks if this component should be embedded into the parent assembly or not.
     * @return bool
     */
    public function IsEmbedded(): bool
    {
        return $this->embedded;
    }
}