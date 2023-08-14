<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Jetson\Assembly\Component\IComponentRegistry;
use Acidtumbleweed\Jetson\Assembly\Condition\IConditionMap;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionProcessor;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\IProcessStack;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStack;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;
use ReflectionException;

/**
 * A package of instructions and component registry data that when packaged, can be executed
 * as a program yielding a request result.
 */
final class Assembly implements IAssemblyContext
{
    /**
     * The stack for this assembly instance if it is being executed without a parent.
     * @var ProcessStack|null
     */
    private ?ProcessStack $stack = null;

    /**
     * The heap for this assembly instance if it is being executed without a parent.
     * @var AssemblyHeap|null
     */
    private ?AssemblyHeap $heap = null;

    private string $exportRoot = '';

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
    )
    {
        $this->heap = new AssemblyHeap();
        $this->stack = new ProcessStack();
    }

    public static function __set_state($arr)
    {
        return new Assembly(
            $arr['instructions'],
            $arr['components']
        );
    }

    /**
     * @inheritDoc
     */
    public function Stack(): IProcessStack
    {
        return $this->stack;
    }

    /**
     * @inheritDoc
     */
    public function Components(): IComponentRegistry
    {
        return $this->components;
    }

    /**
     * @inheritDoc
     */
    public function Conditions(): IConditionMap
    {
        return $this->heap;
    }

    /**
     * @inheritDoc
     */
    public function Variables(): IVariableGroup
    {
        return $this->heap;
    }

    /**
     * Attempts to execute and process all the instructions maintained by this assembly
     * It assumes that all of its children will return a passing result, otherwise a failure
     * status will be returned to the user.
     * @param string $exportRoot
     * @return InstructionResult
     * @throws ReflectionException
     */
    public function Execute(string $exportRoot): InstructionResult
    {
        $this->exportRoot = $exportRoot;

        if (!$this->components->Prime($this))
            return InstructionResult::Fail;

        return InstructionProcessor::Execute($this->instructions, $this);
    }

    /**
     * Executes this assembly as the child of another, meaning that it will process using the same stack.
     * @param IAssemblyContext $parent
     * @return InstructionResult
     */
    public function ExecuteChild(IAssemblyContext $parent): InstructionResult
    {
        return InstructionProcessor::Execute($this->instructions, $parent);
    }

    /**
     * Attempts to package this assembly into a serialized file so that it can be loaded
     * and invoked from a file on the server.
     * @param string $filename
     * @return bool
     */
    public final function ExportSerialized(string $filename): bool
    {
        $potential = serialize($this);

        if (file_put_contents($filename, $potential) !== false)
            return true;

        return false;
    }

    /**
     * Public static helper method for loading an assembly from a file on the server that has been serialized.
     * Returns an Assembly object or false if the file wasn't found or an error occurred.
     * @param string $file
     * @return Assembly|false
     */
    public static function ImportSerialized(string $file): Assembly|false
    {
        if (!file_exists($file))
            return false;

        $potential = unserialize(file_get_contents($file));

        if ($potential instanceof Assembly)
            return $potential;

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

    /**
     * Imports an assembly object from exported php file on the server.
     * @param string $file
     * @return Assembly|false
     */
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
     * @inheritDoc
     */
    public function AssemblyRoot(): string
    {
        return $this->exportRoot;
    }
}
