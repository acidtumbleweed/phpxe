<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Input\IInputParser;
use Acidtumbleweed\Jetson\Compiler\Logging\CompileLog;
use Acidtumbleweed\Jetson\Compiler\Parser\IParser;
use Acidtumbleweed\Jetson\Compiler\Parser\Parser;
use Acidtumbleweed\Jetson\Compiler\Pattern\IPatternService;
use Acidtumbleweed\Jetson\Shared\Component\IComponentService;
use Acidtumbleweed\Jetson\Shared\Stack\IProcessStack;
use Acidtumbleweed\Jetson\Shared\Stack\ProcessStack;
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
     * The primary constructor for CompilerTask objects requiring source markup and available patterns for this
     * Jetson instance.
     * @param IInputParser $inputs
     * @param IPatternService $patterns
     * @param IComponentService $components
     * @param CompileLog $log
     * @param string|null $source
     */
    public function __construct(
        private readonly IInputParser $inputs,
        private readonly IPatternService $patterns,
        private readonly IComponentService $components,
        private readonly CompileLog $log,
        private readonly ?string $source,
    )
    {
        $log->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerTask::__construct()");
        {
            $this->parser = new Parser($source, $inputs);
            $this->stack = new ProcessStack();
            $this->state = new CompilerState();
        }
        $log->Leave();
    }

    /**
     * @inheritDoc
     */
    function Source(): string|null
    {
        return $this->source;
    }

    /**
     * @inheritDoc
     */
    function State(): ICompilerState
    {
        return $this->state;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    function Tick(): InstructionResult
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
    function Task(): ICompilerTask
    {
        return $this;
    }

    /**
     * @inheritDoc
     */
    function Parser(): IParser
    {
        return $this->parser;
    }

    /**
     * @inheritDoc
     */
    function Stack(): IProcessStack
    {
        return $this->stack;
    }

    /**
     * @inheritDoc
     */
    function Components(): IComponentService
    {
        return $this->components;
    }

    /**
     * @inheritDoc
     */
    function Inputs(): IInputParser
    {
        return $this->inputs;
    }

    /**
     * @inheritDoc
     */
    function Patterns(): IPatternService
    {
        return $this->patterns;
    }

    /**
     * @inheritDoc
     */
    function Log(): CompileLog
    {
        return $this->log;
    }
}
