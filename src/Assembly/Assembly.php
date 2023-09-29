<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Assembly\Collection\CollectionRegistry;
use Acidtumbleweed\Jetson\Assembly\Collection\ICollectionRegistry;
use Acidtumbleweed\Jetson\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Jetson\Assembly\Component\IComponentRegistry;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionProcessor;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Pipeline\IAssemblyImporter;
use Acidtumbleweed\Jetson\Assembly\Stack\IProcessStack;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStack;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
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
    private ?ProcessStack $stack;

    /**
     * The heap for this assembly instance if it is being executed without a parent.
     * @var AssemblyHeap|null
     */
    private ?AssemblyHeap $heap;

    /**
     * Keeps track of the collections available to this assembly (must be registered at request time externally).
     * @var CollectionRegistry|null
     */
    private ?CollectionRegistry $collections;

    /**
     * The primary constructor for the Assembly class requiring and array of instructions
     * and a component registry. Use the static load methods to create assemblies from a file
     * or from the cache.
     * @param array $instructions
     * @param IAssemblyImporter $importer
     * @param ComponentRegistry $components
     */
    public function __construct(
        private readonly array $instructions,
        private readonly IAssemblyImporter $importer,
        private readonly ComponentRegistry $components
    )
    {
        $this->heap = new AssemblyHeap();
        $this->stack = new ProcessStack();
        $this->collections = new CollectionRegistry();
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new Assembly(
            $arr['instructions'],
            $arr['importer'],
            $arr['components']
        );
    }

    /**
     * @inheritDoc
     */
    public function Importer(): IAssemblyImporter
    {
        return $this->importer;
    }

    /**
     * @inheritDoc
     */
    public function Instructions(): array
    {
        return $this->instructions;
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
    public function Variables(): IVariableGroup
    {
        $group = $this->Stack()->Peek(ProcessStacks::VariableGroup->value);

        if ($group !== false && $group->value instanceof IVariableGroup)
            return $group->value;

        return $this->heap->Variables();
    }

    /**
     * @inheritDoc
     */
    public function Collections(): ICollectionRegistry
    {
        return $this->collections;
    }

    /**
     * Attempts to execute and process all the instructions maintained by this assembly
     * It assumes that all of its children will return a passing result, otherwise a failure
     * status will be returned to the user.
     * @return InstructionResult
     * @throws ReflectionException
     */
    public function Execute(): InstructionResult
    {
        if (!$this->components->Prime($this))
            return InstructionResult::Fail;

        return InstructionProcessor::Execute($this->instructions, $this);
    }

    /**
     * Executes an assembly as a child of this one, meaning that it will process using the same stack. This is how
     * you can nest & link assemblies within each other. Use carefully if you are manually invoking this method.
     * @param Assembly $child
     * @return InstructionResult
     */
    public function ExecuteLinkedAssembly(Assembly $child): InstructionResult
    {
        return InstructionProcessor::Execute($child->instructions, $this);
    }

    /**
     * @inheritDoc
     */
    public function ExecuteLinkedInstructions(array $instructions): InstructionResult
    {
        return InstructionProcessor::Execute($instructions, $this);
    }
}
