<?php

namespace Acidtumbleweed\Jetson\Compiler;

use Acidtumbleweed\Jetson\Assembly\Assembly;

interface ICompiler
{
    /**
     * A handle to the compiler configuration object that can provide user-defined information to the compiler
     * on how to alter the behavior of the task.
     * @return CompilerConfiguration
     */
    function Configuration(): CompilerConfiguration;

    /**
     * Attempts to parse the provided source into an assembly object. Returns the Assembly if it
     * succeeds or false otherwise.
     * @param string $src
     * @param string $exporter
     * @return Assembly|false
     */
    function CompileSource(string $src, string $exporter = 'serialized'): Assembly|false;
}
