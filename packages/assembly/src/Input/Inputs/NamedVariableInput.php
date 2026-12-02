<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * [Name] - a variable set by the back end, looked up from the innermost scope outwards.
 */
final class NamedVariableInput implements IInput
{
    use RestoresState;

    public function __construct(
        private string|int $name
    ) {}

    public function Name(): string|int { return $this->name; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        $variable = $ctx->LookupVariable($this->name);
        if ($variable === null && $strict)
            throw new AssemblyException("Undefined variable '$this->name'.");
        return $variable;
    }
}
