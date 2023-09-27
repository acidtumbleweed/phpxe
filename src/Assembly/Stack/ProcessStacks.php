<?php

namespace Acidtumbleweed\Jetson\Assembly\Stack;

/**
 * Represents the unique stacks that can be used
 * within the CompilerStack.
 */
enum ProcessStacks: int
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

    /**
     * ICollection
     */
    case Collection = 3;

    /**
     * IComponentAttributes
     */
    case ComponentAttributes = 4;
}
