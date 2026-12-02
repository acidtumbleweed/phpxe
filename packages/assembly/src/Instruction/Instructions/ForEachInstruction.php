<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Collection\CollectionCursor;
use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * <foreach collection="posts"> - repeats its children for each item of a registered collection.
 */
final class ForEachInstruction extends InstructionArray
{
    use RestoresState;

    public function __construct(
        private IInput $collection
    ) {}

    public function Process(Context $ctx): void
    {
        $name = (string)$this->collection->Resolve($ctx);
        $collection = $ctx->Collections()->Get($name)
            ?? throw new AssemblyException("Collection '$name' has not been registered.");

        $count = $collection->Count();
        if ($count === 0)
            return;

        $cursor = new CollectionCursor($collection);
        $ctx->PushCursor($cursor);
        try
        {
            for ($cursor->index = 0; $cursor->index < $count; ++$cursor->index)
                $ctx->ExecuteInstructions($this->children);
        }
        finally
        {
            $ctx->PopCursor();
        }
    }
}
