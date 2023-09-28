<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Attributes\DynamicElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Attributes\ElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Component\IComponent;
use Acidtumbleweed\Jetson\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;

/**
 * A ComponentInstruction uses an index mapping to the component registry so that
 * we can optimize component usage and use individual assemblies for each one.
 */
final class ComponentInstruction extends InstructionArray implements IComponentAttributes
{
    /**
     * The primary constructor for the ComponentInstruction object, requiring its index
     * into the component registry.
     * @param int $component The index into the component registry representing this instruction's instance.
     * @param ElementAttribute[] $attributes An associative array where each attribute is mapped by its name.
     */
    public function __construct(
        private readonly int $component,
        private readonly mixed $attributes = null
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
            $arr['attributes'],
        );
        $inst->__set_state_parent($arr);
        return $inst;
    }

    /**
     * Pushes any required entries onto the stack before processing the children of this element.
     * @param IAssemblyContext $asm
     * @return bool
     */
    private function _PushStacks(IAssemblyContext $asm): bool
    {
        return $this->PushArrayStack($asm)
            && $asm->Stack()->Push(ProcessStacks::ComponentAttributes->value, 0, $this);
    }

    /**
     * Pops any entries from the stack that have been pushed by this element.
     * @param IAssemblyContext $asm
     * @return bool
     */
    private function _PopStacks(IAssemblyContext $asm): bool
    {
        return $this->PopArrayStack($asm)
            && $asm->Stack()->Pop(ProcessStacks::ComponentAttributes->value);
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
            if (!$this->_PushStacks($asm))
                return InstructionResult::Fail;

            if (!$component->Process($this, $this))
            {
                $this->_PopStacks($asm);

                return InstructionResult::Fail;
            }

            $componentAsm = $asm->Components()->GetAssemblyAtIndex($this->component);

            if (!$componentAsm instanceof Assembly)
            {
                $this->_PopStacks($asm);

                return InstructionResult::Fail;
            }

            $return = $componentAsm->ExecuteLinkedAssembly($asm);

            if (!$this->_PopStacks($asm))
                return InstructionResult::Fail;
        }
        else
        {
            $return = InstructionResult::Fail;
        }

        return $return;
    }

    /**
     * @inheritDoc
     */
    public function HasAttribute(string $name): bool
    {
        return $this->attributes != null && array_key_exists($name, $this->attributes);
    }

    /**
     * @inheritDoc
     */
    public function GetAttribute(string $name): IInput
    {
        return $this->attributes[$name];
    }
}
