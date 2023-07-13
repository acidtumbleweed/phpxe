<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;
use Acidtumbleweed\Jetson\Component\ComponentRegistry;

/**
 * A package of instructions and component registry data that when packaged, can be executed
 * as a program yielding a request result.
 */
final class Assembly
{
    /**
     * The stack for this assembly instance if it is being executed without a parent
     * @var CompilerStack|null
     */
    private ?CompilerStack $_stack = null;

    /**
     * The primary constructor for the Assembly class requiring and array of instructions
     * and a component registry. Use the static load methods to create assemblies from a file
     * or from the cache.
     * @param array $instructions
     * @param ComponentRegistry $components
     */
    public function __construct(
        private readonly array $instructions,
        private readonly ComponentRegistry $components
    ) {}

    public static function __set_state($arr)
    {
        return new Assembly($arr['instructions'], $arr['components']);;
    }

    /**
     * Attempts to execute and process all the instructions maintained by this assembly
     * It assumes that all of its children will return a passing result, otherwise a failure
     * status will be returned to the user.
     * @param Assembly|null $parent
     * @return InstructionResult
     */
    public function Execute(?Assembly $parent = null): InstructionResult
    {
        // If we are a child assembly and our parent has a stack, use it
        if ($this->_stack == null && $parent != null && $parent->_stack != null)
        {
            $stack = $parent->_stack;
        }
        // Otherwise, create our own stack and use is
        else
        {
            if ($this->_stack == null)
            {
                $this->_stack = new CompilerStack();
            }

            $stack = $this->_stack;
        }

        return InstructionProcessor::Execute($stack, $this->components, $this->instructions);
    }

    /**
     * Attempts to package this assembly into a serialized file so that it can be loaded
     * and invoked from a file on the server.
     * @param string $filename
     * @return bool
     */
    public final function ToFile(string $filename): bool
    {
        $potential = serialize($this);

        if (file_put_contents($filename, $potential) !== false)
        {
            return true;
        }
        else
        {
            echo "<p>Failed to write file $filename</p>";
        }

        return false;
    }

    /**
     * Attempts to export this to a Php file so that it can be quickly imported.
     * @param string $filename
     * @return bool
     */
    public final function ExportPhp(string $filename): bool
    {
        $potential = var_export($this, true);

        if ($potential == null)
            return false;

        return file_put_contents($filename, '<?php return ' . $potential . '; ?>') !== false;
    }

    public static function ImportPhp(string $file): Assembly|false
    {
        if (!file_exists($file))
            return false;

        $data = include $file;

        if ($data instanceof Assembly)
            return $data;

        unset($data);

        return false;
    }

    /**
     * Public static helper method for loading an assembly from a file on the server.
     * Returns an Assembly object or false if the file wasn't found or an error occurred.
     * @param string $file
     * @return Assembly|false
     */
    public static function FromFile(string $file): Assembly|false
    {
        if (!file_exists($file))
        {
            return false;
        }

        $potential = unserialize(file_get_contents($file));

        if ($potential instanceof Assembly)
        {
            return $potential;
        }

        return false;
    }
}
