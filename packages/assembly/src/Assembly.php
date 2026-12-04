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
     * @param \Closure|null $native   The same program compiled to PHP: function (Context $ctx, array $v): void.
     *                                Natively compiled assemblies (--format=native) run this instead of
     *                                interpreting $instructions.
     */
    // Declared with defaults (not promoted) so assemblies serialized by older versions still load.
    private array $instructions = [];
    private ComponentRegistry $components;
    private ?\Closure $native = null;
    /**
     * How the native function takes its variables. 1 (older builds): function (Context $ctx, array $v), with the
     * globals merged into $v. 2: function (Context $ctx, array $v, array $g), locals and globals apart, so calling a
     * component never copies the globals.
     */
    private int $abi = 1;

    public function __construct(array $instructions, ComponentRegistry $components = new ComponentRegistry(), ?\Closure $native = null, int $abi = 1)
    {
        $this->instructions = $instructions;
        $this->components = $components;
        $this->native = $native;
        $this->abi = $abi;
    }

    public function Native(): ?\Closure
    {
        return $this->native;
    }

    /** See $abi. */
    public function NativeAbi(): int
    {
        return $this->abi;
    }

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
