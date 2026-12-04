<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Scope\LoopCursor;
use Acidtumbleweed\Phpxe\Assembly\Scope\Scope;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\VariableGroup;

/**
 * <foreach collection="{posts}" as="post" key="i">...<else />No posts.</foreach>
 * Repeats its children for each item of an array or Traversable, with the item (and optionally its key) bound as
 * loop variables. The <else /> part runs when there is nothing to loop over.
 */
final class ForEachInstruction extends InstructionArray
{
    use RestoresState;

    /** @var IInstruction[]|null */
    private ?array $empty = null;

    public function __construct(
        private IInput $collection,
        private string $as,
        private ?string $key = null
    ) {}

    public function AppendChild(IInstruction $instruction): void
    {
        if ($this->empty === null)
            $this->children[] = $instruction;
        else
            $this->empty[] = $instruction;
    }

    public function HasElse(): bool { return $this->empty !== null; }

    public function Collection(): IInput { return $this->collection; }

    public function As(): string { return $this->as; }

    public function Key(): ?string { return $this->key; }

    /** @return IInstruction[] */
    public function EmptyChildren(): array { return $this->empty ?? []; }

    public function AddElse(): void
    {
        if ($this->empty !== null)
            throw new AssemblyException('<foreach> can only have one <else>.');
        $this->empty = [];
    }

    public function Process(Context $ctx): void
    {
        $variable = $this->collection->Resolve($ctx);
        // null (set, but nothing in it) loops as an empty list, as in natively compiled code.
        $items = $variable === null || $variable->GetValue() === null ? [] : Variables::Iterable($variable);
        if ($items === null)
            throw new AssemblyException('<foreach> can only loop over an array or Traversable, got ' . get_debug_type($variable->GetValue()) . '.');

        if ($items === [])
        {
            if ($this->empty !== null)
                $ctx->ExecuteInstructions($this->empty);
            return;
        }

        $cursor = new LoopCursor(count($items));
        $variables = new VariableGroup();
        $ctx->PushScope(new Scope($variables, $cursor));
        try
        {
            foreach ($items as $key => $item)
            {
                $variables->Set($this->as, $item);
                if ($this->key !== null)
                    $variables->Set($this->key, $key);
                $ctx->ExecuteInstructions($this->children);
                ++$cursor->index;
            }
        }
        finally
        {
            $ctx->PopScope();
        }
    }
}
