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
     * IPattern
     */
    case Pattern = 1;

    /**
     * IVariableGroup
     */
    case VariableGroup = 2;
}
