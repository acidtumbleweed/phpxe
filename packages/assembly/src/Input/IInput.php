<?php

namespace Acidtumbleweed\Phpxe\Assembly\Input;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * A value that is resolved at request time (or a constant, see StaticInput).
 */
interface IInput
{
    /**
     * @param bool $strict When true, inputs that reference data which doesn't exist (an undefined variable, a missing
     *                     collection field) throw. When false they resolve to null, e.g. for <if cond="...">.
     */
    function Resolve(Context $ctx, bool $strict = true): ?IVariable;
}
