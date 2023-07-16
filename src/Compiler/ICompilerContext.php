<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Compiler\Parser\IParser;
use Acidtumbleweed\Jetson\Compiler\Stack\IStackMap;
use Acidtumbleweed\Jetson\Component\IComponentService;

/**
 * Provides a handle to critical compiler modules to its current tasks are
 * processed.
 */
interface ICompilerContext
{
    /**
     * A handle to the task being processed.
     * @return ICompilerTask
     */
    function Task(): ICompilerTask;

    /**
     * A handle to the parser being used to process the current task.
     * @return IParser
     */
    function Parser(): IParser;

    /**
     * A handle to the stack used to facilitate the execution of an assembly.
     * @return IStackMap
     */
    function Stack(): IStackMap;

    /**
     * A handle to the component service used to retrieve available components.
     * @return IComponentService
     */
    function Components(): IComponentService;
}
