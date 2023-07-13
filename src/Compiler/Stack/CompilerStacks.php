<?php

namespace Acidtumbleweed\Jetson\Compiler\Stack;

/**
 * Represents the unique stacks that can be used
 * within the CompilerStack.
 */
enum CompilerStacks: int
{
    /**
     * IInstructionArray
     */
    case Array = 0;
    /**
     * IInstructionContext
     */
    case Context = 1;
    /**
     * IPattern
     */
    case Pattern = 2;
}
