<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * <if cond="[LoggedIn]"> / <if not cond="[LoggedIn]">. An undefined condition is false.
 */
final class IfInstruction extends InstructionArray
{
    use RestoresState;

    public function __construct(
        private IInput $condition,
        private bool $not = false
    ) {}

    public function Process(Context $ctx): void
    {
        $value = $this->condition->Resolve($ctx, false);
        if (($value !== null && $value->IsTruthy()) !== $this->not)
            $ctx->ExecuteInstructions($this->children);
    }
}
