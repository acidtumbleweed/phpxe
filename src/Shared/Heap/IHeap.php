<?php

namespace Acidtumbleweed\Jetson\Shared\Heap;

use Acidtumbleweed\Jetson\Assembly\Condition\IConditionMap;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariableGroup;

/**
 * The heap grants access to three primary components of Jetson:
 *  1. Variables
 *  2. Conditions
 *  3. Inputs
 */
interface IHeap
{
    function Variables(): IVariableGroup;

    function Conditions(): IConditionMap;
}