<?php

namespace Acidtumbleweed\Jetson\Assembly\Instructions;

use Acidtumbleweed\Jetson\Assembly\IInstruction;
use Acidtumbleweed\Jetson\Assembly\IInstructionArray;
use Acidtumbleweed\Jetson\Assembly\InstructionProcessor;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Component\IComponent;

/**
 * A ComponentInstruction uses an index mapping to the component registry so that
 * we can optimize component usage and use individual assemblies for each one.
 */
final class ComponentInstruction extends InstructionArray
{
    /**
     * The index into the component registry representing this instruction's instance.
     * @var int
     */
    private int $_component;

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
        $inst = new ComponentInstruction($arr['_component']);
        $inst->instructions = $arr['instructions'];
        return $inst;
    }

    /**
     * @inheritDoc
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        // Grab the component from our global instance list
        // and then process its assembly using the data stored here.
        // Its children will be processed once a <children level="1" /> tag is processed.
        $component = $asm->Components()->ComponentAtIndex($this->_component);

        if ($component instanceof IComponent)
            return $component->Process($this) ? InstructionResult::Pass : InstructionResult::Fail;

        return InstructionResult::Fail;
    }
}
