<?php

namespace Acidtumbleweed\Jetson\Compiler\Component\Sources;

use Attribute;

/**
 * A default method of defining where the markup for a file exists.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class FileComponentSource
{
    public function __construct(
        private readonly string $fullPath
    ) {}

    /**
     * Retrieves the file path for a component defining this attribute.
     * @return string
     */
    public function GetPath(): string
    {
        return $this->fullPath;
    }
}
