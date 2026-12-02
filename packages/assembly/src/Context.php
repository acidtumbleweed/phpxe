<?php

namespace Acidtumbleweed\Phpxe\Assembly;

use Acidtumbleweed\Phpxe\Assembly\Collection\ArrayCollection;
use Acidtumbleweed\Phpxe\Assembly\Collection\CollectionCursor;
use Acidtumbleweed\Phpxe\Assembly\Collection\CollectionRegistry;
use Acidtumbleweed\Phpxe\Assembly\Collection\ICollection;
use Acidtumbleweed\Phpxe\Assembly\Component\ComponentFrame;
use Acidtumbleweed\Phpxe\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponent;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\VariableGroup;

/**
 * Everything that belongs to a single execution of an assembly: variables, collections and the runtime stacks.
 *
 * Usage:
 *   $ctx = $loader->Context('index');
 *   $ctx->Set('SiteTitle', 'phpxe')->AddCollection('posts', $rows);
 *   $ctx->Execute();            // echoes the page, or
 *   $html = $ctx->Render();     // returns it
 */
final class Context
{
    private VariableGroup $globals;

    /** @var VariableGroup[] Variable scopes, innermost last. Index 0 is always $globals. */
    private array $scopes;

    /** @var CollectionCursor[] Active foreach loops, innermost last. */
    private array $cursors = [];

    /** @var ComponentFrame[] Active component invocations, innermost last. */
    private array $frames = [];

    /** @var array<class-string, IComponent> */
    private array $componentInstances = [];

    private CollectionRegistry $collections;

    public function __construct(
        private readonly Assembly $assembly,
        private readonly ?AssemblyLoader $loader = null
    )
    {
        $this->globals = new VariableGroup();
        $this->scopes = [$this->globals];
        $this->collections = new CollectionRegistry();
    }

    public function Assembly(): Assembly { return $this->assembly; }

    public function Loader(): ?AssemblyLoader { return $this->loader; }

    // region Variables

    /** The root variable group for this request. */
    public function Globals(): VariableGroup { return $this->globals; }

    /** The innermost variable scope (the component's local scope while a component is processing). */
    public function Variables(): VariableGroup { return $this->scopes[count($this->scopes) - 1]; }

    /**
     * Sets a variable in the current scope, converting plain PHP values (string, int, float, bool, array) to variables.
     */
    public function Set(string|int $name, mixed $value): self
    {
        $this->Variables()->Set($name, $value);
        return $this;
    }

    /** Resolves a variable by walking the scopes from the innermost outwards. */
    public function LookupVariable(string|int $name): ?IVariable
    {
        for ($i = count($this->scopes) - 1; $i >= 0; --$i)
        {
            $variable = $this->scopes[$i]->GetVariable($name);
            if ($variable !== null)
                return $variable;
        }
        return null;
    }

    public function PushScope(VariableGroup $scope): void { $this->scopes[] = $scope; }

    public function PopScope(): void
    {
        if (count($this->scopes) > 1)
            array_pop($this->scopes);
    }

    // endregion

    // region Collections

    public function Collections(): CollectionRegistry { return $this->collections; }

    /**
     * Registers a collection for <foreach collection="...">. Accepts an ICollection or any iterable of rows,
     * where each row is an array/object whose fields are read with {field} inputs.
     */
    public function AddCollection(string $name, ICollection|iterable $collection): self
    {
        $this->collections->Add($name, $collection instanceof ICollection ? $collection : new ArrayCollection($collection));
        return $this;
    }

    public function PushCursor(CollectionCursor $cursor): void { $this->cursors[] = $cursor; }

    public function PopCursor(): void { array_pop($this->cursors); }

    public function Cursor(): ?CollectionCursor
    {
        return $this->cursors[count($this->cursors) - 1] ?? null;
    }

    // endregion

    // region Components

    /** The component registry for the assembly whose instructions are currently executing. */
    public function Components(): ComponentRegistry
    {
        $frame = $this->Frame();
        return $frame === null ? $this->assembly->Components() : $frame->assembly->Components();
    }

    /** The active component invocation, $level frames out from the innermost. */
    public function Frame(int $level = 0): ?ComponentFrame
    {
        return $this->frames[count($this->frames) - 1 - $level] ?? null;
    }

    /**
     * Invokes a component: runs its runtime class (if any), then executes its template assembly with the
     * invocation's attributes and children available to it.
     */
    public function RunComponent(ComponentInstruction $instruction): void
    {
        $registry = $this->Components();
        $index = $instruction->ComponentIndex();
        $meta = $registry->MetaData($index);
        $assembly = $registry->ResolveAssembly($index, $this->loader);

        $frame = new ComponentFrame($instruction, $assembly, count($this->scopes));
        $this->frames[] = $frame;
        $this->scopes[] = new VariableGroup();

        try
        {
            $class = $meta->RuntimeClass();
            if ($class !== null && !$this->ComponentInstance($class)->Process($this, $instruction))
                return;

            $this->ExecuteInstructions($assembly->Instructions());
        }
        finally
        {
            array_pop($this->scopes);
            array_pop($this->frames);
        }
    }

    /**
     * Renders the children authored inside a component invocation. Children belong to the caller, so they run with
     * the caller's component registry, variable scopes and attribute scope ($level 0 = the innermost component).
     */
    public function RenderChildren(int $level = 0): void
    {
        $index = count($this->frames) - 1 - $level;
        if ($index < 0)
            throw new AssemblyException('<children /> was used outside of a component template.');

        $frame = $this->frames[$index];
        $this->InCallerScope($index, fn() => $this->ExecuteInstructions($frame->instruction->Children()));
    }

    /**
     * Resolves one of a component invocation's attribute inputs in the scope of whoever invoked the component.
     */
    public function ResolveInCallerScope(ComponentInstruction $owner, IInput $input): ?IVariable
    {
        for ($index = count($this->frames) - 1; $index >= 0; --$index)
        {
            if ($this->frames[$index]->instruction === $owner)
                return $this->InCallerScope($index, fn() => $input->Resolve($this));
        }

        // Not currently executing (e.g. inspected by a test): resolve in the current scope.
        return $input->Resolve($this);
    }

    /**
     * Runs $fn as if the component frame at $index (and everything inside it) had not been entered yet.
     */
    private function InCallerScope(int $index, callable $fn): mixed
    {
        $savedFrames = $this->frames;
        $savedScopes = $this->scopes;
        $this->scopes = array_slice($this->scopes, 0, $this->frames[$index]->scopeDepth);
        $this->frames = array_slice($this->frames, 0, $index);

        try
        {
            return $fn();
        }
        finally
        {
            $this->frames = $savedFrames;
            $this->scopes = $savedScopes;
        }
    }

    private function ComponentInstance(string $class): IComponent
    {
        if (!isset($this->componentInstances[$class]))
        {
            $instance = new $class();
            if (!$instance instanceof IComponent)
                throw new AssemblyException("Component class '$class' does not implement IComponent.");
            $this->componentInstances[$class] = $instance;
        }
        return $this->componentInstances[$class];
    }

    // endregion

    // region Execution

    /**
     * @param IInstruction[] $instructions
     */
    public function ExecuteInstructions(array $instructions): void
    {
        foreach ($instructions as $instruction)
            $instruction->Process($this);
    }

    /** Executes the assembly, echoing its output. */
    public function Execute(): void
    {
        $this->ExecuteInstructions($this->assembly->Instructions());
    }

    /** Executes the assembly and returns its output instead of echoing it. Nothing is emitted on failure. */
    public function Render(): string
    {
        ob_start();
        try
        {
            $this->Execute();
            return ob_get_contents();
        }
        finally
        {
            ob_end_clean();
        }
    }

    // endregion
}
