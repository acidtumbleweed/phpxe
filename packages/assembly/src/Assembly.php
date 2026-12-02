<?php

namespace Acidtumbleweed\Phpxe\Assembly;

use Acidtumbleweed\Phpxe\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;

/**
 * A compiled, immutable phpxe program: an ordered list of instructions plus the registry of components it uses.
 *
 * An Assembly holds no per-request state, so a single instance can be cached (APCu, opcache via the PHP pipeline,
 * a static) and executed any number of times. All request data lives in a {@see Context}.
 */
final class Assembly
{
    use RestoresState;

    /**
     * @param IInstruction[] $instructions
     */
    public function __construct(
        private array $instructions,
        private ComponentRegistry $components = new ComponentRegistry()
    ) {}

    /**
     * @return IInstruction[]
     */
    public function Instructions(): array
    {
        return $this->instructions;
    }

    public function Components(): ComponentRegistry
    {
        return $this->components;
    }

    /**
     * Creates a fresh request context for this assembly. The loader is only required when the assembly references
     * components that were exported to their own files instead of being embedded.
     */
    public function CreateContext(?AssemblyLoader $loader = null): Context
    {
        return new Context($this, $loader);
    }
}
