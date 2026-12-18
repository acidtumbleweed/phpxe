<?php

namespace Acidtumbleweed\Phpxe\Assembly\Pipeline\Import;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Component\ComponentMetaData;
use Acidtumbleweed\Phpxe\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Condition;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * Reads gzip-compressed, serialized assemblies (*.pxe). Only load files produced by your own build.
 *
 * unserialize() is only allowed to create the classes an assembly is made of: the assembly's own classes
 * ({@see CLASSES}) and instructions, inputs and variables (a plugin's pattern may add its own). Any other class name
 * in the file is refused before anything is created, so a tampered build file can't instantiate arbitrary classes.
 */
final class SerializedImporter implements IAssemblyImporter
{
    public const EXTENSION = '.pxe';

    /** The classes that make up an assembly besides instructions, inputs and variables. */
    public const CLASSES = [Assembly::class, ComponentRegistry::class, ComponentMetaData::class, Condition::class];

    /** What a class in a .pxe file may be, besides {@see CLASSES}. */
    public const INTERFACES = [IInstruction::class, IInput::class, IVariable::class];

    public function ImportAssembly(string $path): Assembly|false
    {
        $file = $path . self::EXTENSION;
        if (!is_file($file))
            return false;

        $contents = file_get_contents($file);
        $decoded = $contents === false ? false : gzdecode($contents);
        if ($decoded === false)
            return false;

        $assembly = unserialize($decoded, ['allowed_classes' => self::AllowedClasses($decoded, basename($file))]);
        return $assembly instanceof Assembly ? $assembly : false;
    }

    /**
     * The classes named in serialized data, each checked against what an assembly may contain.
     *
     * The names are first read from the text, which is cheap. Text inside a template can look like a class name
     * too ('O:8:"stdClass":' in a page about PHP), so only when a name that way isn't allowed is the data read
     * with PHP's own parser and no class allowed at all (objects come back as __PHP_Incomplete_Class: nothing is
     * created and nothing is called) and the classes really in the structure decide.
     *
     * @return string[]
     */
    public static function AllowedClasses(string $serialized, string $file = 'the file'): array
    {
        preg_match_all('/[OC]:\d+:"([^"]*)":/', $serialized, $matches);
        $candidates = array_values(array_unique($matches[1]));
        if (array_filter($candidates, static fn(string $class) => !self::IsAllowed($class)) === [])
            return $candidates;

        $classes = [];
        self::Collect(@unserialize($serialized, ['allowed_classes' => false]), $classes);
        foreach ($classes as $class)
            if (!self::IsAllowed($class))
                throw new AssemblyException("$file isn't an assembly: it contains the class '$class', which an assembly can't hold. Build the site again.");
        return $classes;
    }

    /** Adds the class names of every (incomplete) object in $value to $classes, walking arrays and properties. */
    private static function Collect(mixed $value, array &$classes): void
    {
        if ($value instanceof \__PHP_Incomplete_Class)
        {
            $properties = (array)$value;
            $class = (string)($properties['__PHP_Incomplete_Class_Name'] ?? '');
            unset($properties['__PHP_Incomplete_Class_Name']);
            if ($class !== '' && !in_array($class, $classes, true))
                $classes[] = $class;
            $value = $properties;
        }
        if (is_array($value))
            foreach ($value as $item)
                if (is_array($item) || is_object($item))
                    self::Collect($item, $classes);
    }

    /** Whether a class may be created when an assembly is unserialized. */
    public static function IsAllowed(string $class): bool
    {
        if (in_array($class, self::CLASSES, true))
            return true;
        if (!class_exists($class))
            return false;
        foreach (self::INTERFACES as $interface)
            if (is_a($class, $interface, true))
                return true;
        return false;
    }
}
