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
 *
 */
final class ForEachInstruction extends InstructionArray
{
    public function __construct(
        private readonly IInput $handle
    ) {}

    public static function __set_state($arr)
    {
        return new ForEachInstruction($arr['handle']);
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Process(IAssemblyContext $asm): InstructionResult
    {
        // First, we need to fetch the input to determine the collection ID
        $input = InputFetcher::Fetch($asm, $this->handle);

        // The input may be dynamic/return a variable, so validate the return type and
        // retrieve the variable as a string
        if ($input === false)
            return InstructionResult::Fail;
        elseif ($input instanceof IVariable)
            $input = strval($input->GetValue());

        // Check to see if this collection even exists
        if (!$asm->Collections()->HasCollection($input))
            return InstructionResult::Fail;

        // We will need to push a collection on to the stack so that the children for this
        // element can access its items.
        $entry = new CollectionStackEntry($asm->Collections()->GetCollection($input));

        if (!$asm->Stack()->Push(ProcessStacks::Collection->value, 0, $entry))
            return InstructionResult::Fail;

        // If there's nothing in the collection, don't need to do anything
        $count = $entry->Collection()->Count();

        if ($count == 0)
            return InstructionResult::Pass;

        // For each item in the collection, process the children
        for ($i=0; $i<$count; ++$i)
        {
            if (!$entry->Next())
                return InstructionResult::Fail;

            $result = $this->ProcessChildren($asm);

            switch ($result)
            {
                case InstructionResult::Pass:
                    break;

                default:
                {
                    $asm->Stack()->Pop(ProcessStacks::Collection->value);

                    return $result;
                }
            }
        }

        $asm->Stack()->Pop(ProcessStacks::Collection->value);

        return InstructionResult::Pass;
    }
}
