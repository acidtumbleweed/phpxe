<?php

namespace Acidtumbleweed\Phpxe\Assembly;

use Acidtumbleweed\Phpxe\Assembly\Component\ComponentFrame;
use Acidtumbleweed\Phpxe\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponent;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Phpxe\Assembly\Scope\LoopCursor;
use Acidtumbleweed\Phpxe\Assembly\Scope\Scope;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\VariableGroup;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\ArrayVariable;

/**
 * Everything that belongs to a single execution of an assembly: variables and the runtime stacks.
 *
 *   $ctx = $loader->Context('index');
 *   $ctx->Set('SiteName', 'phpxe')->Set('posts', $rows);
 *   $ctx->Execute();            // echoes the page, or
 *   $html = $ctx->Render();     // returns it
 *
 * Scoping is lexical. Inside a component template, {name} resolves from the template's own loops, then the
 * component's attributes (also available together as {attributes}), then the globals; it never sees the caller's loop variables. Children (<children />)
 * render in the caller's scope.
 */
final class Context
{
    /** @var Scope[] Innermost last. Index 0 is always the globals. */
    private array $scopes;

    /** @var ComponentFrame[] Active component invocations, innermost last. */
    private array $frames = [];

    /** @var array<class-string, IComponent> */
    private array $componentInstances = [];

    public function __construct(
        private readonly Assembly $assembly,
        private readonly ?AssemblyLoader $loader = null
    )
    {
        $this->scopes = [new Scope()];
    }

    public function Assembly(): Assembly { return $this->assembly; }

    public function Loader(): ?AssemblyLoader { return $this->loader; }

    // region Variables

    /** The global variables for this request. */
    public function Globals(): VariableGroup { return $this->scopes[0]->variables; }

    /** The innermost scope's variables (a component's locals while its Process() runs). */
    public function Variables(): VariableGroup { return $this->scopes[count($this->scopes) - 1]->variables; }

    /**
     * Sets a variable in the current scope. Plain PHP values are converted: strings, numbers, bools, arrays
     * (lists of rows for <foreach>, or maps to index with {name[key]}) and objects.
     */
    public function Set(string $name, mixed $value): self
    {
        $this->Variables()->Set($name, $value);
        return $this;
    }

    public function LookupVariable(string $name): ?IVariable
    {
        for ($i = count($this->scopes) - 1; $i > 0; --$i)
        {
            $scope = $this->scopes[$i];
            $variable = $scope->variables->GetVariable($name);
            if ($variable !== null)
                return $variable;
            if ($scope->boundary)
                break;
        }
        return $this->scopes[0]->variables->GetVariable($name);
    }

    public function PushScope(Scope $scope): void { $this->scopes[] = $scope; }

    public function PopScope(): void
    {
        if (count($this->scopes) > 1)
            array_pop($this->scopes);
    }

    /** The innermost <foreach> in the current lexical scope. */
    public function Loop(): ?LoopCursor
    {
        for ($i = count($this->scopes) - 1; $i > 0; --$i)
        {
            if ($this->scopes[$i]->loop !== null)
                return $this->scopes[$i]->loop;
            if ($this->scopes[$i]->boundary)
                break;
        }
        return null;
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
     * Invokes a component: resolves its attributes (in the caller's scope), makes them the component's local
     * variables, runs its runtime class (if any), then executes its template.
     */
    public function RunComponent(ComponentInstruction $instruction): void
    {
        $registry = $this->Components();
        $index = $instruction->ComponentIndex();
        $meta = $registry->MetaData($index);
        $assembly = $registry->ResolveAssembly($index, $this->loader);

        $values = [];
        $locals = new VariableGroup();
        foreach ($instruction->AttributeInputs() as $name => $input)
        {
            $value = $input->Resolve($this);
            if ($value !== null)
                $locals->Set($name, $values[$name] = $value);
        }

        // All attributes as one map: {attributes[class]}, {...attributes}, and the basis of {...rest}.
        $locals->Set('attributes', new ArrayVariable($values));

        $frame = new ComponentFrame($instruction, $assembly, count($this->scopes), $values);
        $this->frames[] = $frame;
        $this->scopes[] = new Scope($locals, null, true);

        try
        {
            $class = $meta->RuntimeClass();
            if ($class !== null && !$this->ComponentInstance($class)->Process($this, $frame))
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
     * Renders the content authored inside a component invocation: the default children, or a named <slot>.
     * It runs in the caller's scope ($level 0 = the innermost component).
     */
    public function RenderChildren(int $level = 0, ?string $slot = null): void
    {
        $index = count($this->frames) - 1 - $level;
        if ($index < 0)
            throw new AssemblyException('<children /> was used outside of a component template.');

        $frame = $this->frames[$index];
        $instructions = $slot === null ? $frame->instruction->Children() : $frame->instruction->Slot($slot);
        if ($instructions === [])
            return;

        $savedFrames = $this->frames;
        $savedScopes = $this->scopes;
        $this->scopes = array_slice($this->scopes, 0, $frame->scopeDepth);
        $this->frames = array_slice($this->frames, 0, $index);

        try
        {
            $this->ExecuteInstructions($instructions);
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
            $instance = class_exists($class) ? new $class() : null;
            if (!$instance instanceof IComponent)
                throw new AssemblyException("Component class '$class' does not exist or does not implement IComponent.");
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
