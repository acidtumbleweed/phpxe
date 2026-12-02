<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Condition;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * <if cond="{a}">...<elseif cond="{b}" />...<else />...</if>
 * The first branch whose condition passes runs; <else /> runs when none do.
 */
final class IfInstruction extends InstructionArray
{
    use RestoresState;

    /** @var array<int, array{0: Condition|null, 1: IInstruction[]}> Branches in order; a null condition is the else. */
    private array $branches;

    public function __construct(Condition $condition)
    {
        $this->branches = [[$condition, []]];
    }

    public function AppendChild(IInstruction $instruction): void
    {
        $this->branches[count($this->branches) - 1][1][] = $instruction;
    }

    public function Children(): array
    {
        return array_merge(...array_column($this->branches, 1));
    }

    /** @return array<int, array{0: Condition|null, 1: IInstruction[]}> */
    public function Branches(): array { return $this->branches; }

    public function HasElse(): bool
    {
        return end($this->branches)[0] === null;
    }

    public function AddElseIf(Condition $condition): void
    {
        if ($this->HasElse())
            throw new AssemblyException('<elseif> can not follow <else>.');
        $this->branches[] = [$condition, []];
    }

    public function AddElse(): void
    {
        if ($this->HasElse())
            throw new AssemblyException('<if> can only have one <else>.');
        $this->branches[] = [null, []];
    }

    public function Process(Context $ctx): void
    {
        foreach ($this->branches as [$condition, $instructions])
        {
            if ($condition === null || $condition->Test($ctx))
            {
                $ctx->ExecuteInstructions($instructions);
                return;
            }
        }
    }
}
