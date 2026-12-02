<?php

namespace Acidtumbleweed\Phpxe\Assembly;

use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;

/**
 * Named runtime services contributed by plugins (and apps), available to component classes through
 * $ctx->Service('name'). The build registers them in build/runtime.php; services are created on first use.
 */
final class Services
{
    /** @var array<string, class-string> */
    private static array $classes = [];

    /** @var array<string, object> */
    private static array $instances = [];

    /**
     * @param array<string, class-string> $services Name => class (constructed without arguments).
     */
    public static function Register(array $services): void
    {
        foreach ($services as $name => $class)
        {
            if ((self::$classes[$name] ?? $class) !== $class)
                unset(self::$instances[$name]);
            self::$classes[$name] = $class;
        }
    }

    public static function Has(string $name): bool
    {
        return isset(self::$classes[$name]);
    }

    public static function Get(string $name): object
    {
        if (isset(self::$instances[$name]))
            return self::$instances[$name];

        $class = self::$classes[$name] ?? throw new AssemblyException("Unknown service '$name'. Is the plugin that provides it installed and the site rebuilt?");
        if (!class_exists($class))
            throw new AssemblyException("Service '$name' needs the class '$class', which can't be loaded.");

        return self::$instances[$name] = new $class();
    }
}
