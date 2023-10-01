<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction\Instructions;

use Acidtumbleweed\Jetson\Assembly\Collection\CollectionStackEntry;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Exception;

/**
 * A ForEach instruction processes all of its
 */
final class ForEachInstruction extends InstructionArray
{
    public function __construct(
        private readonly IInput $handle
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr)
    {
        $inst = new ForEachInstruction($arr['handle']);
        $inst->__set_state_parent($arr);
        return $inst;
    }

    /**
     * Pushes any required entries onto the stack before processing the children of this element.
     * @param IAssemblyContext $asm
     * @param CollectionStackEntry $entry
     * @return bool
     */
    private function _PushStacks(IAssemblyContext $asm, CollectionStackEntry $entry): bool
    {
        return $this->PushArrayStack($asm)
            && $asm->Stack()->Push(ProcessStacks::Collection->value, 0, $entry);
    }

    /**
     * Pops any entries from the stack that have been pushed by this element.
     * @param IAssemblyContext $asm
     * @return bool
     */
    private function _PopStacks(IAssemblyContext $asm): bool
    {
        return $this->PopArrayStack($asm)
            && $asm->Stack()->Pop(ProcessStacks::Collection->value);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        // First, we need to fetch the input to determine the collection ID
        $input = InputFetcher::Fetch($asm, $this->handle);

        // This input is being ignored
        if ($input === true)
            return InstructionResult::Pass;

        // The input may be dynamic/return a variable, so validate the return type and
        // retrieve the variable as a string
        if ($input === false)
            return InstructionResult::Fail;
        elseif ($input instanceof IVariable)
            $input = strval($input->GetValue());

        // Check to see if this collection even exists
        if (!$asm->Collections()->HasCollection($input))
            return InstructionResult::Fail;

        $collection = $asm->Collections()->GetCollection($input);

        if ($collection === false)
            return InstructionResult::Fail;

        // If there's nothing in the collection, don't need to do anything
        $count = $collection->Count();

        if ($count == 0)
            return InstructionResult::Pass;

        // We will need to push a collection on to the stack so that the children for this
        // element can access its items.
        $entry = new CollectionStackEntry($collection);

        //if (!$asm->Stack()->Push(ProcessStacks::Collection->value, 0, $entry))
        if (!$this->_PushStacks($asm, $entry))
            return InstructionResult::Fail;

        // For each item in the collection, process the children
        for ($i=0; $i<$count; ++$i)
        {
            if (!$entry->Next())
            {
                $this->_PopStacks($asm);

                return InstructionResult::Fail;
            }

            // Process the children for each item in the collection
            if (($result = $this->ProcessChildren($asm)) != InstructionResult::Pass)
            {
                // Something went wrong, pop the collection and return the current result
                $this->_PopStacks($asm);

                return $result;
            }
        }

        if (!$this->_PopStacks($asm))
            return InstructionResult::Fail;

        return InstructionResult::Pass;
    }
}
