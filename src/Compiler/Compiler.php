<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Assembly\InstructionResult;

/**
 * The Compiler is the main object used to compile Jetson markup into an assembly that
 * can later be used to execute the instructions generated from to it.
 */
final class Compiler
{
    /**
     * Maintains an associative mapping to patterns registered to the compiler.
     * @var array
     */
    private array $_patterns = [];

    /**
     * The primary constructor for Compiler objects that spins up the Module & Component Services.
     */
    public function __construct()
    {
        $this->_RegisterCorePatterns();
    }

    /**
     * Attempts to parse the provided source into an assembly object. Returns the Assembly if it
     * succeeds or false otherwise.
     * @param string $src
     * @return Assembly|false
     */
    public function ParseFromSource(string $src): Assembly|false
    {
        $task = new CompilerTask($src, $this->_patterns);

        if ($task->Run() == InstructionResult::Pass)
            return $task->State()->Assembly();

        return false;
    }

    /**
     * Registers the core patterns and also all patterns defined by any modules via the Module service.
     * @return void
     */
    private function _RegisterCorePatterns(): void
    {
        // $this->_patterns["if"] = new IfPattern();
    }
}
