<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Component\IComponentService;
use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Assembly\Stack\IProcessStack;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStack;
use Acidtumbleweed\Jetson\Compiler\Input\IInputParser;
use Acidtumbleweed\Jetson\Compiler\Logging\CompileLog;
use Acidtumbleweed\Jetson\Compiler\Parser\IParser;
use Acidtumbleweed\Jetson\Compiler\Parser\Parser;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPatternService;
use Acidtumbleweed\Jetson\Compiler\Pipeline\IAssemblyExporter;
use Acidtumbleweed\Jetson\Compiler\Pipeline\IPipelineService;
use Acidtumbleweed\Jetson\Compiler\Pipeline\PipelineEntry;
use Exception;
use Monolog\Level;

/**
 * Represents a task to compile a specific set of markup which could
 * be for a component, view or any other module.
 */
final class CompilerTask implements ICompilerTask, ICompilerContext
{
    /**
     * The parser instance being used to manage this compiler task.
     * @var Parser
     */
    private Parser $parser;

    /**
     * The stack for this compiler task instance.
     * @var ProcessStack
     */
    private ProcessStack $stack;

    /**
     * The unique state for this compiler task instance.
     * @var CompilerState
     */
    private CompilerState $state;

    /**
     * The PipelineEntry for this compiler task.
     * @var PipelineEntry
     */
    private readonly PipelineEntry $pipelineEntry;

    /**
     * The primary constructor for CompilerTask objects requiring source markup and available patterns for this
     * Jetson instance.
     * @param ICompiler $compiler
     * @param IPipelineService $pipelineService
     * @param IInputParser $inputs
     * @param IPatternService $patterns
     * @param IComponentService $components
     * @param CompileLog $log
     * @param string|null $source
     * @param string $exporter
     */
    public function __construct(
        // TODO: Can potentially just wrap up everything into ICompiler and remove the need for ICompilerTask & ICompilerContext
        private readonly ICompiler $compiler,
        private readonly IPipelineService $pipelineService,
        private readonly IInputParser $inputs,
        private readonly IPatternService $patterns,
        private readonly IComponentService $components,
        private readonly CompileLog $log,
        private readonly ?string $source,
        string $pipeline = 'serialized'
    )
    {
        $log->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerTask::__construct()");
        {
            $this->parser = new Parser($source, $inputs);
            $this->stack = new ProcessStack();
            $this->state = new CompilerState();

            if (!$this->pipelineService->HasPipeline($pipeline))
                return $log->LeaveMessage(Level::Error, "Failed to find an pipeline with the key $pipeline", false);
            else
                $this->pipelineEntry = $this->pipelineService->GetPipeline($pipeline);
        }
        $log->Leave();
    }

    /**
     * @inheritDoc
     */
    public function Source(): string|null
    {
        return $this->source;
    }

    /**
     * @inheritDoc
     */
    public function State(): ICompilerState
    {
        return $this->state;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function Tick(): InstructionResult
    {
        return $this->state->Tick($this);
    }

    /**
     * Runs a tick on the state until it completes. If async is true, it will process the entire task and return,
     * otherwise it will tick once.
     * @param bool $async
     * @return InstructionResult
     * @throws Exception
     */
    public function Run(bool $async = true): InstructionResult
    {
        if (!$async) return $this->Tick();

        do
        {
            $result = $this->Tick();
        }
        while($result == InstructionResult::Pending);

        return $result;
    }

    /**
     * @inheritDoc
     */
    public function Compiler(): ICompiler
    {
        return $this->compiler;
    }

    /**
     * @inheritDoc
     */
    public function Pipeline(): IPipelineService
    {
        return $this->pipelineService;
    }

    /**
     * @inheritDoc
     */
    function PipelineEntry(): PipelineEntry
    {
        return $this->pipelineEntry;
    }

    /**
     * @inheritDoc
     */
    public function Task(): ICompilerTask
    {
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function Parser(): IParser
    {
        return $this->parser;
    }

    /**
     * @inheritDoc
     */
    public function Stack(): IProcessStack
    {
        return $this->stack;
    }

    /**
     * @inheritDoc
     */
    public function Inputs(): IInputParser
    {
        return $this->inputs;
    }

    /**
     * @inheritDoc
     */
    public function Patterns(): IPatternService
    {
        return $this->patterns;
    }

    /**
     * @inheritDoc
     */
    public function Log(): CompileLog
    {
        return $this->log;
    }

    /**
     * @inheritDoc
     */
    public function ComponentService(): IComponentService
    {
        return $this->components;
    }
}
