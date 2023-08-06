<?php

namespace Acidtumbleweed\Jetson\Compiler;

/**
 * A container class representing a single compile job in a potential array of them.
 */
final class CompilerJob
{
    /**
     * @param string $file The file which this job will export its contents to
     * @param CompilerTask $task The task that represents the work of this job
     */
    public function __construct(
        public string $file,
        public CompilerTask $task
    ) {}
}
