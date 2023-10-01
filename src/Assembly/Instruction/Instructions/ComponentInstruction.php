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
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\ArrayVariable;
use Exception;

/**
 * A ComponentInstruction uses an index mapping to the component registry so that
 * we can optimize component usage and use individual assemblies for each one.
 */
final class ComponentInstruction extends InstructionArray implements IComponentAttributes
{
    /**
     * @var IInput[]|null
     */
    private ?array $attributes = null;

    /**
     * The primary constructor for the ComponentInstruction object, requiring its index
     * into the component registry.
     * @param int $component The index into the component registry representing this instruction's instance.
     * @param ElementAttribute[] $elementAttributes An associative array where each attribute is mapped by its name.
     * @throws Exception
     */
    public function __construct(
        private readonly int $component,
        mixed $elementAttributes = null
    )
    {
        if (!empty($elementAttributes))
        {
            $this->attributes = [];
            if (!$this->_CreateAttributeInputs($elementAttributes))
                throw new Exception('');
        }
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     * @throws Exception
     */
    public static function __set_state(array $arr)
    {
        $inst = new ComponentInstruction(
            $arr['component'],
        );
        $inst->attributes = $arr['attributes'];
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

            if ($componentAsm instanceof Assembly)
            {
                $return = $componentAsm->ExecuteLinkedAssembly($asm);
            }
            elseif ($componentAsm instanceof ArrayVariable)
            {
                $return = $asm->ExecuteLinkedInstructions($componentAsm->GetValue());
            }
            else
            {
                $this->_PopStacks($asm);

                return InstructionResult::Fail;
            }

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
        return !empty($this->attributes) && array_key_exists($name, $this->attributes);
    }

    /**
     * @inheritDoc
     */
    public function GetAttribute(string $name): IInput
    {
        return $this->attributes[$name];
    }

    /**
     * @param ElementAttribute[] $elementAttributes
     * @return bool
     */
    private function _CreateAttributeInputs(array $elementAttributes): bool
    {
        foreach ($elementAttributes as $name=>$elementAttribute)
        {
            $sequentialInput = $elementAttribute->GenerateInputSequential();

            if ($sequentialInput === true)
                continue;

            if ($sequentialInput === false)
                return false;

            $this->attributes[$name] = $sequentialInput;
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function AttributeKeys(): array|false
    {
        if (empty($this->attributes))
            return false;
        return array_keys($this->attributes);
    }
}
