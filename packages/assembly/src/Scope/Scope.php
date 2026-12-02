<?php

namespace Acidtumbleweed\Phpxe\Assembly\Scope;

use Acidtumbleweed\Phpxe\Assembly\Variable\VariableGroup;

/**
 * One level of variable scope: the globals, a component's locals (its attributes) or one <foreach> loop.
 */
final class Scope
{
    /**
     * @param bool $boundary True for a component's local scope: lookups that miss here skip straight to the
     *                       globals instead of continuing into the caller's scopes.
     */
    public function __construct(
        public readonly VariableGroup $variables = new VariableGroup(),
        public readonly ?LoopCursor $loop = null,
        public readonly bool $boundary = false
    ) {}
}
