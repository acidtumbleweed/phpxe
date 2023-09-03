<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Component\IComponent;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;

/**
 * A ComponentInstruction uses an index mapping to the component registry so that
 * we can optimize component usage and use individual assemblies for each one.
 */
final class ComponentInstruction extends InstructionArray
{
    /**
     * The primary constructor for the ComponentInstruction object, requiring its index
     * into the component registry.
     * @param int $component The index into the component registry representing this instruction's instance.
     * @param mixed|null $data Potential data for this component, if a data service was able to provide any.
     */
    public function __construct(
        private readonly int $component,
        private readonly mixed $data = null
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        $inst = new ComponentInstruction(
            $arr['component'],
            $arr['data'],
        );
        $inst->__set_state_parent($arr);
        return $inst;
    }

    /**
     * @inheritDoc
     */
    public function Process(IAssemblyContext $asm): InstructionResult
    {
        // Grab the component from our global instance list
        // and then process its assembly using the data stored here.
        // Its children will be processed once a <children level="1" /> tag is processed.
        $component = $asm->Components()->GetComponentAtIndex($this->component);

        if ($component instanceof IComponent)
        {
            if (!$component->Process($this, $this->data))
                return InstructionResult::Fail;

            $componentAsm = $asm->Components()->GetAssemblyAtIndex($this->component);

            if (!$componentAsm instanceof Assembly)
                return InstructionResult::Fail;

            return $componentAsm->ExecuteChild($asm);
        }

        return InstructionResult::Fail;
    }
}
