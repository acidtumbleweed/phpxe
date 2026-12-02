<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\ConcatInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\SpreadInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\StaticInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\VariableInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\InstructionArray;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\HtmlInstruction;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\BoolVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\StringVariable;
use Acidtumbleweed\Phpxe\Compiler\Input\InputPosition;
use Acidtumbleweed\Phpxe\Parser\Node\Attribute;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;
use Acidtumbleweed\Phpxe\Parser\Node\INode;
use Acidtumbleweed\Phpxe\Parser\Node\TextNode;
use Acidtumbleweed\Phpxe\Parser\Value\InputValue;
use Acidtumbleweed\Phpxe\Parser\Value\IValue;

/**
 * Compiles one source (a page or a component template) into an Assembly. Patterns use it to turn attributes into
 * inputs and to report errors with source positions.
 */
final class CompileContext
{
    /** @var IInstruction[] */
    private array $root = [];

    /** @var array<int, array{name: string, instruction: InstructionArray, node: ElementNode}> */
    private array $open = [];

    private ?HtmlInstruction $html = null;

    private ComponentRegistry $registry;

    /** @var array<string, int> Component name => index in this assembly's registry. */
    private array $componentIndex = [];

    /** @var array<string, true> Every variable name the source uses, for {...rest}. */
    private array $usedNames = [];

    /** @var SpreadInput[] The {...rest} spreads in this source. */
    private array $restSpreads = [];

    public function __construct(
        private readonly Compiler $compiler,
        private readonly string $sourceName
    )
    {
        $this->registry = new ComponentRegistry();
    }

    public function Compiler(): Compiler { return $this->compiler; }

    public function SourceName(): string { return $this->sourceName; }

    /**
     * @param INode[] $nodes
     */
    public function Compile(array $nodes): Assembly
    {
        foreach ($nodes as $node)
        {
            if ($node instanceof TextNode)
            {
                foreach ($node->segments as $segment)
                    $this->Html($segment instanceof InputValue ? $this->Input($segment, InputPosition::Text, $node) : $segment->Raw());
            }
            elseif ($node instanceof ElementNode)
                $this->Element($node);
        }

        if ($this->open !== [])
        {
            $top = end($this->open);
            throw $this->Error("<{$top['name']}> is never closed", $top['node']);
        }

        foreach ($this->restSpreads as $spread)
            $spread->Exclude(array_merge(array_keys($this->usedNames), ['attributes']));

        return new Assembly($this->root, $this->registry);
    }

    // region Elements

    private function Element(ElementNode $element): void
    {
        if (!$element->HasStaticName())
        {
            // <{name}> on its own outputs the input; with attributes or as an end tag it is a dynamically named element.
            if ($element->closure !== ElementClosure::End && $element->attributes === [])
                $this->Html($this->Input($element->name, InputPosition::Text, $element));
            else
                $this->HtmlElement($element);
            return;
        }

        $name = $element->Name();
        $pattern = $this->compiler->Configuration()->Pattern($name);
        $component = $pattern === null ? $this->compiler->Configuration()->Component($name) : null;

        if ($pattern === null && $component === null)
        {
            $this->HtmlElement($element);
            return;
        }

        if ($element->closure === ElementClosure::End)
        {
            $this->Close($element);
            return;
        }

        $instruction = $pattern !== null ? $pattern->Compile($element, $this) : $this->ComponentInstruction($element);
        if ($instruction === null)
        {
            // The pattern modified the enclosing element (e.g. <else />); following content starts a new HTML run.
            $this->html = null;
            return;
        }
        $this->Add($instruction);

        if ($element->closure === ElementClosure::Open)
        {
            if (!$instruction instanceof InstructionArray)
                throw $this->Error("<$name> can not have content; write it as <$name />", $element);
            $this->open[] = ['name' => $name, 'instruction' => $instruction, 'node' => $element];
        }
    }

    private function Close(ElementNode $element): void
    {
        $name = $element->Name();
        $top = end($this->open);

        if ($top === false)
            throw $this->Error("</$name> has no matching <$name>", $element);
        if ($top['name'] !== $name)
            throw $this->Error("</$name> found, but <{$top['name']}> (opened at {$top['node']->Position()}) is still open", $element);

        array_pop($this->open);
        $this->html = null;
    }

    private function HtmlElement(ElementNode $element): void
    {
        if ($element->IsStatic())
        {
            $this->Html($element->Raw());
            return;
        }

        $this->Html($element->closure === ElementClosure::End ? '</' : '<');
        $this->Segments([$element->name], InputPosition::ElementName, $element);

        foreach ($element->attributes as $attribute)
        {
            $this->Html(' ');
            $this->Segments([$attribute->name], InputPosition::AttributeName, $element);
            if ($attribute->value !== null)
            {
                $quote = $attribute->quote !== '' ? $attribute->quote : '"';
                $this->Html("=$quote");
                $this->Segments($attribute->value, InputPosition::AttributeValue, $element);
                $this->Html($quote);
            }
        }

        $this->Html($element->closure === ElementClosure::SelfClosing ? ' />' : '>');
    }

    /**
     * @param IValue[] $segments
     */
    private function Segments(array $segments, InputPosition $position, ElementNode $element): void
    {
        foreach ($segments as $segment)
            $this->Html($segment instanceof InputValue ? $this->Input($segment, $position, $element) : $segment->Raw());
    }

    // endregion

    // region Components

    private function ComponentInstruction(ElementNode $element): ComponentInstruction
    {
        $attributes = [];
        foreach ($element->attributes as $attribute)
        {
            if (!$attribute->IsStaticName())
                throw $this->Error("Component <{$element->Name()}> can not have a dynamic attribute name ({$attribute->Name()})", $element);
            $attributes[$attribute->Name()] = $this->AttributeInput($attribute, $element);
        }

        return new ComponentInstruction($this->ComponentIndex($element), $attributes);
    }

    private function ComponentIndex(ElementNode $element): int
    {
        $name = $element->Name();
        if (isset($this->componentIndex[$name]))
            return $this->componentIndex[$name];

        $definition = $this->compiler->Configuration()->Component($name);
        $assembly = $this->compiler->CompileComponent($name, $element, $this);

        return $this->componentIndex[$name] = $this->registry->Add($definition->MetaData(), $definition->embed ? $assembly : null);
    }

    // endregion

    // region Inputs (also used by patterns)

    /**
     * Converts an attribute to a single input: a boolean attribute becomes true, static text keeps its natural type
     * ("3" is an int, "true" a bool), a lone input is used as-is and anything else is concatenated.
     */
    public function AttributeInput(Attribute $attribute, INode $node): IInput
    {
        if ($attribute->value === null)
            return new StaticInput(new BoolVariable(true));

        if ($attribute->IsStaticValue())
            return new StaticInput(self::Guess($attribute->RawValue()));

        if (count($attribute->value) === 1)
            return $this->Input($attribute->value[0], InputPosition::AttributeValue, $node);

        return new ConcatInput(array_map(
            fn(IValue $segment) => $segment instanceof InputValue
                ? $this->Input($segment, InputPosition::AttributeValue, $node)
                : new StaticInput(new StringVariable($segment->Raw())),
            $attribute->value
        ));
    }

    public function RequireAttributeInput(ElementNode $element, string $name): IInput
    {
        $attribute = $element->Attribute($name);
        if ($attribute === null || $attribute->value === null)
            throw $this->Error("<{$element->Name()}> requires a $name=\"...\" attribute", $element);
        return $this->AttributeInput($attribute, $element);
    }

    /**
     * An attribute that must hold a variable, such as cond="{loggedIn}" or collection="{posts}".
     */
    public function VariableAttributeInput(ElementNode $element, string $name, string $example): IInput
    {
        $attribute = $element->Attribute($name);
        if ($attribute === null || $attribute->value === null || $attribute->IsStaticValue())
            throw $this->Error("<{$element->Name()}> needs a variable in $name=\"...\", e.g. $example", $element);
        return $this->AttributeInput($attribute, $element);
    }

    /**
     * An attribute that must be a plain name known at compile time, such as as="post" or slot="head".
     */
    public function NameAttribute(ElementNode $element, string $name, bool $required): ?string
    {
        $attribute = $element->Attribute($name);
        if ($attribute === null)
            return $required ? throw $this->Error("<{$element->Name()}> requires a $name=\"...\" attribute", $element) : null;

        $value = $attribute->RawValue();
        if (!$attribute->IsStaticValue() || !preg_match('/^[A-Za-z_][\w\-]*$/', $value))
            throw $this->Error("<{$element->Name()}> $name=\"...\" must be a plain name like \"post\", not \"$value\"", $element);
        return $value;
    }

    /** The innermost open phpxe element's instruction (if, foreach, a component...), or null at the top level. */
    public function OpenInstruction(): ?InstructionArray
    {
        return $this->open === [] ? null : end($this->open)['instruction'];
    }

    public function Input(IValue $value, InputPosition $position, INode $node): IInput
    {
        if (!$value instanceof InputValue)
            return new StaticInput(new StringVariable($value->Raw()));

        $factory = $this->compiler->Configuration()->InputFactory($value->delimiters)
            ?? throw $this->Error("No input factory is registered for {$value->delimiters}", $node);

        try
        {
            $input = $factory->Create($value->handle, $position);
        }
        catch (CompileException $e)
        {
            throw $this->Error($e->getMessage(), $node);
        }

        if ($input instanceof VariableInput)
            $this->usedNames[$input->Name()] = true;
        elseif ($input instanceof SpreadInput && $value->handle === '...rest')
            $this->restSpreads[] = $input;

        return $input;
    }

    public static function Guess(string $text): \Acidtumbleweed\Phpxe\Assembly\Variable\IVariable
    {
        if (preg_match('/^-?\d+$/', $text) && (string)(int)$text === $text)
            return Variables::From((int)$text);
        if (is_numeric($text) && preg_match('/^-?\d*\.\d+$/', $text))
            return Variables::From((float)$text);
        $lower = strtolower($text);
        if ($lower === 'true' || $lower === 'false')
            return Variables::From($lower === 'true');
        return new StringVariable($text);
    }

    // endregion

    // region Output

    private function Html(string|IInput $segment): void
    {
        if ($this->html === null)
        {
            $this->html = new HtmlInstruction();
            $this->Append($this->html);
        }
        $this->html->Append($segment);
    }

    private function Add(IInstruction $instruction): void
    {
        $this->html = null;
        $this->Append($instruction);
    }

    private function Append(IInstruction $instruction): void
    {
        if ($this->open === [])
            $this->root[] = $instruction;
        else
            end($this->open)['instruction']->AppendChild($instruction);
    }

    public function Error(string $message, ?INode $node): CompileException
    {
        return CompileException::At($message, $node, $this->sourceName);
    }

    // endregion
}
