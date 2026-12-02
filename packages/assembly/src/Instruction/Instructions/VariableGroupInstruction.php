<?php

namespace Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * <vars path="user/address"> - makes a variable group the innermost scope for its children. Variables that the group
 * doesn't define still resolve from the outer scopes.
 */
final class VariableGroupInstruction extends InstructionArray
{
    use RestoresState;

    public function __construct(
        private IInput $path
    ) {}

    public function Process(Context $ctx): void
    {
        $path = (string)$this->path->Resolve($ctx);
        $group = $ctx->Variables();
        foreach (explode('/', trim($path, '/')) as $token)
            $group = $group->GetGroup($token) ?? throw new AssemblyException("Variable group '$path' does not exist.");

        $ctx->PushScope($group);
        try
        {
            $ctx->ExecuteInstructions($this->children);
        }
        finally
        {
            $ctx->PopScope();
        }
    }
}
