<?php

namespace Acidtumbleweed\Jetson\Assembly\Instruction;

/**
 * The various result types that performing an instruction can yield.
 */
enum InstructionResult: int
{
    /**
     * The instruction has completed with a passing result.
     */
    case Pass = 0;
    /**
     * The instruction has completed with a failing result.
     */
    case Fail = 1;
    /**
     * The instruction has not finished and requires additional ticks.
     */
    case Pending = 2;
    /**
     * The instruction has finished with a severe exception, more severe than a failure.
     */
    case Exception = 3;
}
