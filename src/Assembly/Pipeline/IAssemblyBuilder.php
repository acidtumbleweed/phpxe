<?php

namespace Acidtumbleweed\Jetson\Assembly\Pipeline;

use Acidtumbleweed\Jetson\Assembly\Assembly;

/**
 * The core interface for the Assembly Builder, an object that allows users to easily plug in the primary
 * components of an Assembly to assist in the process.
 */
interface IAssemblyBuilder
{
    /**
     * Sets the instructions for this Assembly.
     * @param array $instructions
     * @return IAssemblyBuilder
     */
    function SetInstructions(array $instructions): IAssemblyBuilder;

    /**
     * Begins the addition of a new Component, that has a set of its own data that needs to be authored.
     * @return IAssemblyComponentBuilder
     */
    function AddComponent(): IAssemblyComponentBuilder;

    /**
     * Compiles all the builder info into a final Assembly output.
     * @return Assembly
     */
    function Build(): Assembly;
}
