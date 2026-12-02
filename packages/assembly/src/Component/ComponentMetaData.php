<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\RestoresState;

/**
 * What the runtime needs to know about a component: its name, the runtime class to process it (null for
 * template-only components) and whether its template assembly is embedded or loaded from "com/<name>".
 */
final class ComponentMetaData
{
    use RestoresState;

    public function __construct(
        private string $name,
        private ?string $runtimeClass = null,
        private bool $embedded = false
    ) {}

    public function Name(): string { return $this->name; }

    public function RuntimeClass(): ?string { return $this->runtimeClass; }

    public function IsEmbedded(): bool { return $this->embedded; }
}
