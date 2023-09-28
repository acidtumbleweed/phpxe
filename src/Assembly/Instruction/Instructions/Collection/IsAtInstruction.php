<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions\Collection;

use Acidtumbleweed\Jetson\Assembly\Collection\CollectionStackEntry;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Exception;

/**
 * A conditional instruction that processes its children only if the current collection
 * on the stack is at the specified iteration.
 */
final class IsAtInstruction extends InstructionArray
{
    /**
     * @param IInput $index
     * @param bool $not Can be used to invert this check.
     */
    public function __construct(
        private readonly IInput $index,
        private readonly bool $not = false
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        return new IsAtInstruction($arr['index'], $arr['not']);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        $entry = $asm->Stack()->Peek(ProcessStacks::Collection->value);

        if ($entry === false)
            return InstructionResult::Fail;

        $index = InputFetcher::Fetch($asm, $this->index);

        if (!($index instanceof IntVariable))
            return InstructionResult::Fail;

        $index = $index->GetValue();

        if ($entry->value instanceof CollectionStackEntry)
        {
            $collection = $entry->value;

            if (($collection->Index() == $index) != $this->not)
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