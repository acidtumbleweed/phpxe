<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\InstructionResult;
use Acidtumbleweed\Jetson\Compiler\Parser\Parser;
use Acidtumbleweed\Jetson\Compiler\Stack\CompilerStack;
use Acidtumbleweed\Jetson\Component\ComponentService;

/**
 * Represents a task to compile a specific set of markup which could
 * be for a component, view or any other module.
 */
final class CompilerTask implements ICompilerContext
{
    /**
     * The parser instance being used to manage this compiler task.
     * @var Parser
     */
    private Parser $parser;

    /**
     * The stack for this compiler task instance.
     * @var CompilerStack
     */
    private CompilerStack $stack;

    /**
     * The unique state for this compiler task instance.
     * @var CompilerState
     */
    private CompilerState $state;

    /**
     * The primary constructor for CompilerTask objects requiring source markup and available patterns for this
     * Jetson instance.
     * @param string|null $source
     * @param array|null $patterns
     */
    public function __construct(
        private readonly ?string $source,
        private readonly ?array $patterns
    )
    {
        $this->parser = new Parser($source);
        $this->stack = new CompilerStack();
        $this->state = new CompilerState();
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
     */
    function Tick(): InstructionResult
    {
        return $this->state->Tick($this, $this->parser, $this->stack, ComponentService::Instance());
    }

    /**
     * Runs a tick on the state until it completes. Could be set up for eventual fiber support.
     * @return InstructionResult
     */
    public function Run(): InstructionResult
    {
        do
        {
            $result = $this->Tick();
        }
        while($result == InstructionResult::Pending);

        return $result;
    }
}
