<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;

/**
 * The test of an <if>/<elseif>: cond="{x}" alone checks truthiness; adding eq/gt/gte/lt/lte="value" compares.
 * "not" inverts the result. An undefined value is never truthy and never compares equal.
 */
final class Condition
{
    use RestoresState;

    public const OPERATORS = ['eq', 'gt', 'gte', 'lt', 'lte'];

    public function __construct(
        private IInput $subject,
        private ?string $operator = null,
        private ?IInput $operand = null,
        private bool $not = false
    ) {}

    public function Subject(): IInput { return $this->subject; }

    public function Operator(): ?string { return $this->operator; }

    public function Operand(): ?IInput { return $this->operand; }

    public function IsNegated(): bool { return $this->not; }

    public function Test(Context $ctx): bool
    {
        return $this->Evaluate($ctx) !== $this->not;
    }

    private function Evaluate(Context $ctx): bool
    {
        $value = $this->subject->Resolve($ctx, false);
        if ($value === null)
            return false;

        if ($this->operator === null)
            return $value->IsTruthy();

        $operand = $this->operand->Resolve($ctx, false);
        if ($operand === null)
            return false;

        $order = Variables::Compare($value, $operand);
        return match ($this->operator)
        {
            'eq' => $order === 0,
            'gt' => $order > 0,
            'gte' => $order >= 0,
            'lt' => $order < 0,
            'lte' => $order <= 0,
        };
    }
}
