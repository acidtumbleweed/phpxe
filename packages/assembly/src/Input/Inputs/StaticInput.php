<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input\Inputs;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\RestoresState;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * A value known at compile time.
 */
final class StaticInput implements IInput
{
    use RestoresState;

    public function __construct(
        private IVariable $variable
    ) {}

    public function Variable(): IVariable { return $this->variable; }

    public function Resolve(Context $ctx, bool $strict = true): ?IVariable
    {
        return $this->variable;
    }
}
