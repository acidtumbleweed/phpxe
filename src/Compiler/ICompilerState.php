<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;

/**
 * The interface for compiler states that are intended to be used for accessing its data.
 * The CompilerState object has methods that we don't want to expose to users, so this is one
 * way that it can be masked.
 */
interface ICompilerState
{
    /**
     * Returns the assembly object generated from this task if completed or null otherwise.
     * @return Assembly|null
     */
    public function Assembly(): ?Assembly;

    /**
     * Returns a handle to this compiler state's component registry
     * @return ComponentRegistry
     */
    public function ComponentRegistry(): ComponentRegistry;

    /**
     * Returns a handle to the last element parsed or null if one doesn't exist.
     * @return ParsedElement|null
     */
    public function LastElement(): ?ParsedElement;
}
