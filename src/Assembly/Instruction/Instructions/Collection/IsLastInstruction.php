<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\Collection;

use Acidtumbleweed\Jetson\Assembly\Collection\CollectionStackEntry;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;

/**
 * A conditional instruction that processes its children only if the current collection
 * on the stack is at its last iteration only.
 */
final class IsLastInstruction extends InstructionArray
{
    /**
     * @param bool $not Can be used to invert this check.
     */
    public function __construct(
        private readonly bool $not = false
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new IsLastInstruction($arr['not']);
    }

    /**
     * @inheritDoc
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $entry = $asm->Stack()->Peek(ProcessStacks::Collection->value);

        if ($entry === false)
            return InstructionResult::Fail;

        if ($entry->value instanceof CollectionStackEntry)
        {
            $collection = $entry->value;

            if (($collection->Index() == ($collection->Collection()->Count()-1)) != $this->not)
            {
                if (!$this->PushArrayStack($asm))
                    return InstructionResult::Fail;

                $result = $this->ProcessChildren($asm);

                if (!$this->PopArrayStack($asm))
                    return InstructionResult::Fail;

                return $result;
            }

            return InstructionResult::Pass;
        }

        return InstructionResult::Fail;
    }
}