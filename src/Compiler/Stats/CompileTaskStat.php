<?php

namespace Acidtumbleweed\Jetson\Compiler\Stats;

/**
 * The unique stats tracked by a compiler task.
 */
enum CompileTaskStat: int
{
    case Component = 0;
    case InputStatic = 1;
    case InputDynamic = 2;
    case Element = 3;
    case Instruction = 4;
    case Pattern = 5;
    case Count = 6;
}
