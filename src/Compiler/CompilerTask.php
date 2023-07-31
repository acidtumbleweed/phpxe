<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Instruction\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Logging\CompileLog;
use Acidtumbleweed\Jetson\Compiler\Parser\IParser;
use Acidtumbleweed\Jetson\Compiler\Parser\Parser;
use Acidtumbleweed\Jetson\Shared\Component\ComponentService;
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
     * @param CompileLog $log
     * @param string|null $source
     * @param array|null $patterns
     */
    public function __construct(
        private readonly CompileLog $log,
        private readonly ?string $source,
        private readonly ?array $patterns
    )
    {
        $log->Enter(Level::Debug, "Acidtumbleweed\Jetson\Compiler\CompilerTask::__construct()");
        {
            $this->parser = new Parser($source);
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
     */
    function HasPattern(string $key): bool
    {
        return $this->patterns != null && array_key_exists($key, $this->patterns);
    }

    /**
     * @inheritDoc
     */
    function GetPattern(string $key): object
    {
        return $this->patterns[$key];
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
        if (!$async)
            return $this->Tick();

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
        return ComponentService::Instance();
    }

    /**
     * @inheritDoc
     */
    function Log(): CompileLog
    {
        return $this->log;
    }
}
