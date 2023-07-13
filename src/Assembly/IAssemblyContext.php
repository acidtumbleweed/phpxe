<?php

namespace Acidtumbleweed\Jetson\Assembly;

use Acidtumbleweed\Jetson\Compiler\Stack\IStackMap;
use Acidtumbleweed\Jetson\Component\IComponentRegistry;

interface IAssemblyContext
{
    function Stack(): IStackMap;

    function ComponentRegistry(): IComponentRegistry;
}
