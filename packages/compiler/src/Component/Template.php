<?php

namespace Acidtumbleweed\Phpxe\Compiler\Component;

/**
 * Points a component class at its template file, relative to the class file: #[Template('card.html')].
 * Alternative to implementing ICompilerComponent::Template().
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class Template
{
    public function __construct(
        public readonly string $path
    ) {}
}
