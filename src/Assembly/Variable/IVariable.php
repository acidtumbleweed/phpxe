<?php

namespace Acidtumbleweed\Jetson\Assembly\Variable;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;

/**
 * The core interface for all variables.
 */
interface IVariable
{
    /**
     * Checks to see if there is a valid value set for this variable.
     * @return bool
     */
    function HasValue(): bool;

    /**
     * Returns the value for this variable in its true form.
     * @return mixed
     */
    function GetValue(): mixed;

    /**
     * Attempts to store a variable from an input string representing it.
     * @param string $input
     * @return bool
     */
    function TrySet(string $input): bool;

    /**
     * Returns this variable in string form.
     * @return string
     */
    public function __toString(): string;

    /**
     * Compiles this variable into a string.
     * @param IAssemblyContext $asm
     * @return string
     */
    function Compile(IAssemblyContext $asm): string;
}
