<?php

namespace Acidtumbleweed\Jetson\Assembly\Instructions;

use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\InstructionProcessor;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;
use Acidtumbleweed\Jetson\Component\IComponent;
use Acidtumbleweed\Jetson\Component\IComponentRegistry;

/**
 * A ComponentInstruction uses an index mapping to the component registry so that
 * we can optimize component usage and use individual assemblies for each one.
 */
final class ComponentInstruction implements IInstructionArray
{
    /**
     * The index into the component registry representing this instruction's instance.
     * @var int
     */
    private int $_component;

    /**
     * @var array
     */
    private array $_instructions = [];

    /**
     * The primary constructor for the ComponentInstruction object, requiring its index
     * into the component registry.
     * @param int $index
     */
    public function __construct(int $index)
    {
        $this->_component = $index;
    }

    public static function __set_state($arr)
    {
        $inst = new ComponentInstruction($arr['_component']);;
        $inst->_instructions = $arr['_instructions'];
        return $inst;
    }

    /**
     * @inheritDoc
     */
    function Process(CompilerStack $stack, IComponentRegistry $components): InstructionResult
    {
        // TODO: Grab the component from our global instance list
        //  and then process its assembly using the data stored here.
        //  Its children will be processed once a <elements level="1" /> tag is processed.

        $component = $components->ComponentAtIndex($this->_component);

        if ($component instanceof IComponent)
        {
            return $component->Process($this) ? InstructionResult::Pass : InstructionResult::Fail;
        }

        return InstructionResult::Fail;
    }

    /**
     * @inheritDoc
     */
    function ProcessChildren(CompilerStack $stack, IComponentRegistry $components): InstructionResult
    {
        return InstructionProcessor::Execute($stack, $components, $this->_instructions);
    }

    /**
     * @inheritDoc
     */
    function InstructionCount(): int
    {
        return count($this->_instructions);
    }

    /**
     * @inheritDoc
     */
    function InstructionAtIndex(int $index): IInstruction|false
    {
        return $this->_instructions[$index];
    }

    /**
     * @inheritDoc
     */
    function AppendInstruction(IInstruction $i): bool
    {
        $this->_instructions []= $i;
        return true;
    }
}
