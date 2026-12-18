<?php

namespace Acidtumbleweed\Phpxe\Compiler;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Component\ComponentRegistry;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\AttributeNameInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\ClassListInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\UrlInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\ConcatInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\DynamicAttributeInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Condition;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\SpreadInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\StaticInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\TagNameInput;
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
use Acidtumbleweed\Phpxe\Parser\Position;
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

    /** The input being compiled is at this position (text inputs), else at its node. */
    private ?Position $inputAt = null;

    /**
     * @param string[]    $consumed    Attributes the component's class uses itself; never forwarded by {...rest}.
     * @param string|null $runtimeName How runtime errors name this source ("article.html"); defaults to $sourceName.
     */
    public function __construct(
        private readonly Compiler $compiler,
        private readonly string $sourceName,
        private readonly array $consumed = [],
        private readonly ?string $runtimeName = null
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
                // Each {variable} in text is located exactly (for runtime errors), counting from the node's start.
                $line = $node->Position()->line;
                $column = $node->Position()->column;
                foreach ($node->segments as $segment)
                {
                    if ($segment instanceof InputValue)
                    {
                        $this->inputAt = new Position(0, $line, $column);
                        $this->Html($this->Input($segment, InputPosition::Text, $node));
                        $this->inputAt = null;
                    }
                    else
                        $this->Html($segment->Text());

                    $raw = $segment->Raw();
                    $breaks = substr_count($raw, "\n");
                    if ($breaks === 0)
                        $column += strlen($raw);
                    else
                    {
                        $line += $breaks;
                        $column = strlen($raw) - strrpos($raw, "\n");
                    }
                }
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
            $spread->Exclude(array_merge(array_keys($this->usedNames), $this->consumed, ['attributes']));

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
        $classList = $this->ClassList($element);

        if ($classList === null && $element->IsStatic())
        {
            $this->Html($element->Raw());
            return;
        }

        // Spreads ({...rest}, {...map}) are compiled first: a class they carry joins the element's own class="...".
        $spreads = [];
        foreach ($element->attributes as $attribute)
            if (self::IsSpread($attribute))
                $spreads[spl_object_id($attribute)] = $this->Input($attribute->name, InputPosition::AttributeName, $element);
        if ($spreads !== [] && self::HasClassAttribute($element))
            $classList = $this->MergeSpreadClasses($element, $classList, $spreads);

        $this->Html($element->closure === ElementClosure::End ? '</' : '<');
        // A tag name from a variable is checked when the page runs: it must be a plain tag name, never markup.
        $this->Html($element->name instanceof InputValue
            ? new TagNameInput($this->Input($element->name, InputPosition::ElementName, $element))
            : $element->name->Raw());

        $classWritten = false;
        foreach ($element->attributes as $attribute)
        {
            // class="..." and class:name="..." are written once, merged, where the first of them appears.
            if ($classList !== null && self::IsClassAttribute($attribute))
            {
                if (!$classWritten)
                {
                    $this->Html(' class="');
                    $this->Html($classList);
                    $this->Html('"');
                    $classWritten = true;
                }
                continue;
            }

            // A spread writes its own leading space, so nothing is left behind when it's empty.
            if (isset($spreads[spl_object_id($attribute)]))
            {
                $this->Html($spreads[spl_object_id($attribute)]);
                continue;
            }

            $this->Html(' ');
            $quote = $attribute->quote !== '' ? $attribute->quote : '"';
            $valueParts = fn() => array_map(
                fn(IValue $segment) => $segment instanceof InputValue
                    ? $this->Input($segment, InputPosition::AttributeValue, $element)
                    : $segment->Text(),
                $attribute->value
            );
            if ($attribute->name instanceof InputValue)
            {
                // A name from a variable is checked when the page runs: it can never add other attributes or markup.
                $name = $this->Input($attribute->name, InputPosition::AttributeName, $element);
                if ($attribute->value !== null && !$attribute->IsStaticValue())
                {
                    // Name and value both from variables: only the page knows whether the name is a URL attribute,
                    // so the pair is written and checked together (DynamicAttributeInput).
                    $this->Html(new DynamicAttributeInput($name, $valueParts(), $quote, $element->HasStaticName() ? $element->Name() : ''));
                    continue;
                }
                $this->Html(new AttributeNameInput($name));
            }
            else
            {
                $this->Html($attribute->name->Raw());
                if (strtolower($attribute->Name()) === 'srcdoc' && $attribute->value !== null && !$attribute->IsStaticValue())
                    throw $this->Error('srcdoc="..." can not take a variable: its value is a whole HTML document, which escaping can not make safe. Give the frame a page of its own and point src="..." at it', $element);
            }
            if ($attribute->value !== null)
            {
                $this->Html("=$quote");
                // A URL from a variable is checked when the page runs: never javascript: and the like (UrlInput).
                if ($attribute->IsStaticName() && !$attribute->IsStaticValue() && UrlInput::Checks($element->Name(), $attribute->Name()))
                    $this->Html(new UrlInput($valueParts()));
                else
                    $this->Segments($attribute->value, InputPosition::AttributeValue, $element);
                $this->Html($quote);
            }
        }

        $this->Html($element->closure === ElementClosure::SelfClosing ? ' />' : '>');
    }

    /**
     * <div class="box" {...rest}> called with class="mt-4" renders class="box mt-4": the spreads' "class" keys are
     * added to the element's class list (after it) and left out of the spreads, so the element never gets two class
     * attributes (browsers ignore the second).
     *
     * @param array<int, IInput> $spreads
     */
    private function MergeSpreadClasses(ElementNode $element, ?ClassListInput $classList, array $spreads): ClassListInput
    {
        $parts = [];
        $base = $classList?->Base();
        if ($classList === null)
            foreach ($element->attributes as $attribute)
                if ($attribute->IsStaticName() && $attribute->Name() === 'class' && $attribute->value !== null)
                {
                    $base = $this->AttributeInput($attribute, $element);
                    break;
                }
        if ($base !== null)
            $parts[] = $base;

        foreach ($spreads as $spread)
        {
            if (!$spread instanceof SpreadInput)
                continue;
            $source = $spread->Source();
            $parts[] = new StaticInput(new StringVariable(' '));
            $parts[] = new VariableInput($source->Name(), [...$source->Path(), 'class'], true);
            $spread->Exclude(['class']);
        }

        return new ClassListInput(new ConcatInput($parts), $classList?->Toggles() ?? []);
    }

    /**
     * @param IValue[] $segments
     */
    private function Segments(array $segments, InputPosition $position, ElementNode $element): void
    {
        foreach ($segments as $segment)
            $this->Html($segment instanceof InputValue ? $this->Input($segment, $position, $element) : $segment->Text());
    }

    // endregion

    // region Components

    private function ComponentInstruction(ElementNode $element): ComponentInstruction
    {
        $attributes = [];
        $classList = $this->ClassList($element);
        foreach ($element->attributes as $attribute)
        {
            if ($classList !== null && self::IsClassAttribute($attribute))
            {
                $attributes['class'] ??= $classList;
                continue;
            }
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
                : new StaticInput(new StringVariable($segment->Text())),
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
            return new StaticInput(new StringVariable($value->Text()));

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

        $variable = $input instanceof SpreadInput ? $input->Source() : $input;
        if ($variable instanceof VariableInput)
        {
            $variable->SetLocation(($this->runtimeName ?? $this->sourceName) . ':' . ($this->inputAt ?? $node->Position()));
            $defaults = $this->compiler->Configuration()->Defaults();
            if (array_key_exists($variable->Name(), $defaults))
                $variable->SetDefault($defaults[$variable->Name()]);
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

    // region Class toggles

    private static function IsSpread(Attribute $attribute): bool
    {
        return $attribute->name instanceof InputValue && str_starts_with($attribute->name->handle, '...');
    }

    private static function HasClassAttribute(ElementNode $element): bool
    {
        foreach ($element->attributes as $attribute)
            if (self::IsClassAttribute($attribute))
                return true;
        return false;
    }

    private static function IsClassAttribute(Attribute $attribute): bool
    {
        return $attribute->IsStaticName() && ($attribute->Name() === 'class' || str_starts_with($attribute->Name(), 'class:'));
    }

    /**
     * Merges class="..." with class:name="condition" toggles, or returns null when the element has no toggles.
     */
    private function ClassList(ElementNode $element): ?ClassListInput
    {
        $toggles = [];
        $base = null;
        foreach ($element->attributes as $attribute)
        {
            if (!$attribute->IsStaticName())
                continue;

            $name = $attribute->Name();
            if ($name === 'class' && $attribute->value !== null)
                $base ??= $this->AttributeInput($attribute, $element);
            elseif (str_starts_with($name, 'class:'))
            {
                $class = substr($name, 6);
                if (!preg_match('/^[A-Za-z_\-][\w\-]*$/', $class))
                    throw $this->Error("\"$name\" needs a class name after \"class:\", e.g. class:active=\"{isActive}\"", $element);
                if ($attribute->value === null)
                    throw $this->Error("$name needs a condition, e.g. $name=\"{isActive}\" or $name=\"{page} eq home\"", $element);
                $toggles[$class] = $this->InlineCondition($attribute, $element);
            }
        }

        return $toggles === [] ? null : new ClassListInput($base, $toggles);
    }

    /**
     * Parses an attribute value as a condition: "{a}", "not {a}", "{a} eq {b}", "{n} gt 0", "not {page} eq home".
     * Operators are the same as <if>'s: eq, gt, gte, lt, lte.
     */
    public function InlineCondition(Attribute $attribute, INode $node): Condition
    {
        // Tokenize: inputs stay whole, text is split on whitespace.
        $tokens = [];
        foreach ($attribute->value ?? [] as $segment)
        {
            if ($segment instanceof InputValue)
                $tokens[] = $segment;
            else
                foreach (preg_split('/\s+/', $segment->Text(), -1, PREG_SPLIT_NO_EMPTY) as $word)
                    $tokens[] = $word;
        }

        $raw = $attribute->RawValue();
        $fail = fn(string $why) => $this->Error("{$attribute->Name()}=\"$raw\": $why. Use \"{a}\", \"not {a}\" or \"{a} eq {b}\" (eq, gt, gte, lt, lte)", $node);

        $not = ($tokens[0] ?? null) === 'not';
        if ($not)
            array_shift($tokens);

        $operand = function ($token) use ($node, $fail): IInput {
            if ($token === null)
                throw $fail('a value is missing');
            if ($token instanceof InputValue)
                return $this->Input($token, InputPosition::AttributeValue, $node);
            if (in_array($token, Condition::OPERATORS, true) || $token === 'not')
                throw $fail("\"$token\" is in the wrong place");
            return new StaticInput(self::Guess($token));
        };

        $subject = $tokens[0] ?? null;
        if (!$subject instanceof InputValue)
            throw $fail('the condition must start with a variable');
        $subject = $operand($subject);

        if (count($tokens) === 1)
            return new Condition($subject, null, null, $not);

        $operator = $tokens[1];
        if (!is_string($operator) || !in_array($operator, Condition::OPERATORS, true))
            throw $fail('expected an operator after the first value');
        if (count($tokens) !== 3)
            throw $fail(count($tokens) < 3 ? 'a value is missing' : 'there is more than one comparison');

        return new Condition($subject, $operator, $operand($tokens[2]), $not);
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
