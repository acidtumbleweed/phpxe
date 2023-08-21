<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Pipeline\IAssemblyExporter;
use Acidtumbleweed\Jetson\Compiler\Pipeline\PipelineEntry;

/**
 * The core interface for all compiler contexts, which provide
 * information about the current compiler's capability and source.
 */
interface ICompilerTask
{
    /**
     * Returns the source being compiled by this compiler or null if it doesn't exist.
     * @return string|null
     */
    function Source(): string|null;

    /**
     * Returns the compiler state for this task context, it contains current information
     * about the state of the task.
     * @return ICompilerState
     */
    function State(): ICompilerState;

    /**
     * Processes the next compiler iteration and captures its state.
     * @return InstructionResult
     */
    function Tick(): InstructionResult;

    /**
     * Retrieves the exporter object specified for this task, which is used to compile assemblies.
     * @return PipelineEntry
     */
    function PipelineEntry(): PipelineEntry;
}
