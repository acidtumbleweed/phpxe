<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * The runtime half of a component. This is the only component code that ships to a deployed site.
 *
 * Compile-time behaviour (template source, compile hooks) lives in a compiler-side class that extends the runtime
 * class and implements the compiler's ICompilerComponent, so the runtime never needs the compiler installed.
 */
interface IComponent
{
    /**
     * Runs at request time just before the component's template executes. Use $ctx->Set() to provide variables
     * local to this component's template. Return false to render nothing for this invocation.
     */
    function Process(Context $ctx, IComponentAttributes $attributes): bool;
}
