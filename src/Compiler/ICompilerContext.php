<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Compiler\Logging\CompileLog;
use Acidtumbleweed\Jetson\Compiler\Parser\IParser;
use Acidtumbleweed\Jetson\Shared\Component\IComponentService;
use Acidtumbleweed\Jetson\Shared\Input\IInputContext;
use Acidtumbleweed\Jetson\Shared\Stack\IProcessStack;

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
     * @return IProcessStack
     */
    function Stack(): IProcessStack;

    /**
     * A handle to the component service used to retrieve available components.
     * @return IComponentService
     */
    function Components(): IComponentService;

    /**
     * A handle to the input context for this compiler task.
     * @return IInputContext
     */
    function InputContext(): IInputContext;

    /**
     * A handle to this compiler's logging interface.
     * @return CompileLog
     */
    function Log(): CompileLog;
}
