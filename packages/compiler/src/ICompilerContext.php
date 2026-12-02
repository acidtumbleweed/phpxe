<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Stack\IProcessStack;
use Acidtumbleweed\Phpxe\Compiler\Component\IComponentService;
use Acidtumbleweed\Phpxe\Parser\Input\IInputParser;
use Acidtumbleweed\Phpxe\Compiler\Logging\CompileLog;
use Acidtumbleweed\Phpxe\Parser\IParser;
use Acidtumbleweed\Phpxe\Compiler\Instruction\IPatternService;
use Acidtumbleweed\Phpxe\Compiler\Pipeline\IPipelineService;

/**
 * Provides a handle to critical compiler modules to its current tasks are
 * processed.
 */
interface ICompilerContext
{
    /**
     * A handle to the root compiler object that is running the tasks.
     * @return ICompiler
     */
    function Compiler(): ICompiler;

    /**
     * A handle to this compiler's pipeline service, to gain access to the available exporters.
     * @return IPipelineService
     */
    function Pipeline(): IPipelineService;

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
     * A handle to the input parser, which allows users to include dynamic data in their markup.
     * @return IInputParser
     */
    function Inputs(): IInputParser;

    /**
     * A handle to the pattern service which is used to parse custom elements within the markup.
     * @return IPatternService
     */
    function Patterns(): IPatternService;

    /**
     * A handle to the global component service which provides the compiler access to the components configured
     * for this instance of phpxe.
     * @return IComponentService
     */
    function ComponentService(): IComponentService;

    /**
     * A handle to this compiler's logging interface.
     * @return CompileLog
     */
    function Log(): CompileLog;
}
