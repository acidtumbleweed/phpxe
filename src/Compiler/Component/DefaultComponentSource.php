<?php

namespace Acidtumbleweed\Jetson\Compiler\Component;

use Acidtumbleweed\Jetson\Assembly\Component\ComponentMetaData;
use Acidtumbleweed\Jetson\Compiler\Component\Sources\FileComponentSource;
use ReflectionClass;
use ReflectionException;

/**
 * By default, components should define a FileComponentSource attribute so that the source markup
 * file can be referenced by the compiler.
 */
final class DefaultComponentSource implements IComponentSource
{
    /**
     * @inheritDoc
     * @throws ReflectionException
     */
    public function GetSource(ComponentMetaData $metaData): string|false
    {
        $refClass = new ReflectionClass($metaData->GetClass());

        $attributes = $refClass->getAttributes(FileComponentSource::class);

        if (count($attributes) < 1)
            return false;

        $source = $attributes[0]->newInstance();

        if ($source instanceof FileComponentSource)
            return file_get_contents($source->GetPath());

        return false;
    }
}
