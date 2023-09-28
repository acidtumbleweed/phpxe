<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;
use Acidtumbleweed\Jetson\Compiler\Stats\CompileTaskStats;

interface ICompiler
{
    /**
     * A handle to the compiler configuration object that can provide user-defined information to the compiler
     * on how to alter the behavior of the task.
     * @return CompilerConfiguration
     */
    function Configuration(): CompilerConfiguration;

    /**
     * A handle to this compile task's stats, which keep track of certain aspects of this process.
     * @return CompileTaskStats
     */
    function Stats(): CompileTaskStats;

    /**
     * Attempts to parse the provided source into an assembly object. Returns the Assembly if it
     * succeeds or false otherwise.
     * @param string $src
     * @param string $exporter
     * @return Assembly|false
     */
    function CompileSource(string $src, string $exporter = 'serialized'): Assembly|false;
}
