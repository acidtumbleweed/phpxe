<?php

namespace Acidtumbleweed\Phpxe\Compiler\Native;

use Acidtumbleweed\Phpxe\Assembly\Assembly;
use Acidtumbleweed\Phpxe\Assembly\Input\IInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\AttributeNameInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\ClassListInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\UrlInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\ConcatInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\DynamicAttributeInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\SpreadInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\TagNameInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\StaticInput;
use Acidtumbleweed\Phpxe\Assembly\Input\Inputs\VariableInput;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Condition;
use Acidtumbleweed\Phpxe\Assembly\Instruction\IInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ChildrenInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ComponentInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\CursorInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\ForEachInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\HtmlInstruction;
use Acidtumbleweed\Phpxe\Assembly\Instruction\Instructions\IfInstruction;
use Acidtumbleweed\Phpxe\Assembly\Native\Runtime;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;
use Acidtumbleweed\Phpxe\Assembly\Variable\Variables;
use Acidtumbleweed\Phpxe\Compiler\CompileException;

/**
 * Turns a compiled assembly into PHP source that builds the same Assembly with a native function attached.
 *
 * The generated function receives the context and the visible variables as a plain array ($v). Loop variables are PHP
 * locals, resolved at compile time, so scoping stays lexical with no scope stack: a component's children and slots
 * become closures that capture the caller's locals. Output is echoed directly with htmlspecialchars.
 */
final class NativeGenerator
{
    /** Generated files alias the runtime helpers as R (see NativeExporter::Source()). */
    private const R = 'R';

    /** @var array<int, array<string, string>> Lexical loop scopes: template variable name => PHP variable. */
    private array $loops = [];

    /** @var array<int, array{index: string, count: string}> Cursor variables of the enclosing loops. */
    private array $cursors = [];

    private int $depth = 0;
    private int $counter = 0;

    /** PHP source of an expression that evaluates to the Assembly (including embedded component assemblies). */
    public function AssemblyExpression(Assembly $assembly, string $indent = ''): string
    {
        $saved = [$this->loops, $this->cursors, $this->depth];
        $this->loops = [];
        $this->cursors = [];
        $this->depth = 0;

        $registry = $assembly->Components();
        $lines = ["(static function () {", "    \$r = new \\Acidtumbleweed\\Phpxe\\Assembly\\Component\\ComponentRegistry();"];
        for ($i = 0; $i < $registry->Count(); ++$i)
        {
            $meta = $registry->MetaData($i);
            $embedded = $registry->Embedded($i);
            $lines[] = sprintf(
                "    \$r->Add(new \\Acidtumbleweed\\Phpxe\\Assembly\\Component\\ComponentMetaData(%s, %s, %s)%s);",
                self::Literal($meta->Name()),
                self::Literal($meta->RuntimeClass()),
                self::Literal($meta->IsEmbedded()),
                $embedded === null ? '' : ', ' . (new self())->AssemblyExpression($embedded, '    ')
            );
        }

        $body = $this->Block($assembly->Instructions(), '        ');
        // $v = the template's own variables (a component's attributes), $g = the globals (native ABI 2).
        $lines[] = "    return new \\Acidtumbleweed\\Phpxe\\Assembly\\Assembly([], \$r, static function (\\Acidtumbleweed\\Phpxe\\Assembly\\Context \$ctx, array \$v, array \$g): void {";
        $lines[] = rtrim($body);
        $lines[] = "    }, 2);";
        $lines[] = "})()";

        [$this->loops, $this->cursors, $this->depth] = $saved;
        return implode("\n", array_map(fn($line) => $line === '' ? '' : $indent . $line, $lines));
    }

    // region Instructions

    /**
     * @param IInstruction[] $instructions
     */
    private function Block(array $instructions, string $indent): string
    {
        $code = '';
        foreach ($instructions as $instruction)
            $code .= $this->Instruction($instruction, $indent);
        return $code;
    }

    private function Instruction(IInstruction $instruction, string $i): string
    {
        return match (true)
        {
            $instruction instanceof HtmlInstruction => $this->Html($instruction, $i),
            $instruction instanceof IfInstruction => $this->If($instruction, $i),
            $instruction instanceof ForEachInstruction => $this->ForEach($instruction, $i),
            $instruction instanceof CursorInstruction => $this->Cursor($instruction, $i),
            $instruction instanceof ChildrenInstruction => "{$i}\$ctx->RenderChildren({$instruction->Level()}, " . self::Literal($instruction->SlotName()) . ");\n",
            $instruction instanceof ComponentInstruction => $this->Component($instruction, $i),
            // Instructions from custom patterns: run them as objects. They see the context, not loop variables.
            default => "{$i}\\unserialize(" . self::Literal(serialize($instruction)) . ")->Process(\$ctx);\n",
        };
    }

    private function Html(HtmlInstruction $html, string $i): string
    {
        $parts = [];
        foreach ($html->Segments() as $segment)
        {
            if (is_string($segment))
                $parts[] = self::Literal($segment);
            elseif ($segment instanceof StaticInput)
                $parts[] = self::Literal(Variables::Escape($segment->Variable()));
            else
                $parts[] = $this->Output($segment);
        }
        return $parts === [] ? '' : $i . 'echo ' . implode(', ', $parts) . ";\n";
    }

    /** An escaped output expression for an input. */
    private function Output(IInput $input): string
    {
        if ($input instanceof SpreadInput)
            return $this->Spread($input);

        if ($input instanceof UrlInput)
            return $this->Url($input);

        if ($input instanceof DynamicAttributeInput)
            return $this->Attr($input);

        if ($input instanceof ClassListInput)
            return "\\htmlspecialchars(" . $this->Value($input) . ", " . Runtime::ESCAPE_FLAGS . ", 'UTF-8')";

        $t = '$o' . $this->counter++;
        return "(\\is_string($t = " . $this->Value($input) . ") ? \\htmlspecialchars($t, " . Runtime::ESCAPE_FLAGS . ", 'UTF-8') : (\\is_int($t) ? $t : " . self::R . "::E($t)))";
    }

    private function If(IfInstruction $if, string $i): string
    {
        $code = '';
        foreach ($if->Branches() as $n => [$condition, $instructions])
        {
            $head = match (true)
            {
                $condition === null => 'else',
                $n === 0 => 'if (' . $this->Condition($condition) . ')',
                default => 'elseif (' . $this->Condition($condition) . ')',
            };
            $code .= ($n === 0 ? $i : '') . "$head {\n" . $this->Block($instructions, "$i    ") . "$i} ";
        }
        return rtrim($code) . "\n";
    }

    private function ForEach(ForEachInstruction $loop, string $i): string
    {
        $d = ++$this->depth;
        $items = "\$items$d";
        $index = "\$i$d";
        $count = "\$n$d";
        $item = self::LocalName($loop->As(), $d);
        $scope = [$loop->As() => $item];
        $key = '$k' . $d;
        if ($loop->Key() !== null)
            $scope[$loop->Key()] = $key;

        $code = "$i$items = " . self::R . "::Iter(" . $this->Value($loop->Collection()) . ");\n";
        $code .= "{$i}if ($items !== []) {\n";
        $code .= "$i    $count = \\count($items);\n";
        $code .= "$i    $index = 0;\n";
        $code .= "$i    foreach ($items as $key => $item) {\n";

        $this->loops[] = $scope;
        $this->cursors[] = ['index' => $index, 'count' => $count];
        $code .= $this->Block($loop->Children(), "$i        ");
        array_pop($this->loops);
        array_pop($this->cursors);
        --$this->depth;

        $code .= "$i        ++$index;\n";
        $code .= "$i    }\n";
        $code .= "$i}";
        $empty = $this->Block($loop->EmptyChildren(), "$i    ");
        $code .= $empty === '' ? "\n" : " else {\n$empty$i}\n";
        return $code;
    }

    private function Cursor(CursorInstruction $cursor, string $i): string
    {
        $loop = end($this->cursors);
        if ($loop === false)
            return "$i" . self::R . "::Fail('<is_first>, <is_last> and <is_at> must be used inside a <foreach>.');\n";

        $test = match ($cursor->Kind())
        {
            CursorInstruction::FIRST => "{$loop['index']} === 0",
            CursorInstruction::LAST => "{$loop['index']} === {$loop['count']} - 1",
            CursorInstruction::AT => "{$loop['index']} === (int)" . self::R . '::S(' . $this->Value($cursor->Index()) . ')',
        };
        if ($cursor->IsNegated())
            $test = "!($test)";

        return "{$i}if ($test) {\n" . $this->Block($cursor->Children(), "$i    ") . "$i}\n";
    }

    private function Component(ComponentInstruction $component, string $i): string
    {
        $attributes = [];
        foreach ($component->AttributeInputs() as $name => $input)
            $attributes[] = self::Literal((string)$name) . ' => ' . $this->Value($input);

        $children = $component->Children() === [] ? 'null' : $this->Closure($component->Children(), $i);
        $slots = [];
        foreach ($component->Slots() as $name => $slot)
            $slots[] = self::Literal((string)$name) . ' => ' . $this->Closure($slot->Children(), $i);

        return "{$i}\$ctx->RunNative({$component->ComponentIndex()}, [" . implode(', ', $attributes) . "], $children, [" . implode(', ', $slots) . "]);\n";
    }

    /** Content passed to a component, as a closure that captures the caller's lexical scope. */
    private function Closure(array $instructions, string $i): string
    {
        $captured = ['$ctx', '$v', '$g'];
        foreach ($this->loops as $scope)
            foreach ($scope as $local)
                $captured[] = $local;
        foreach ($this->cursors as $cursor)
            array_push($captured, $cursor['index'], $cursor['count']);
        for ($d = 1; $d <= $this->depth; ++$d)
            $captured[] = "\$k$d";

        $body = $this->Block($instructions, "$i    ");
        return 'static function () use (' . implode(', ', array_unique($captured)) . ") {\n$body$i}";
    }

    // endregion

    // region Values

    /** A raw-value expression for an input (strict: undefined variables throw, unless {name?}). */
    private function Value(?IInput $input, bool $strict = true): string
    {
        return match (true)
        {
            $input === null => 'null',
            $input instanceof StaticInput => self::Constant($input->Variable()),
            $input instanceof VariableInput => $this->Variable($input, $strict),
            $input instanceof ConcatInput => self::R . '::Cat([' . implode(', ', array_map(fn($part) => $this->Value($part, $strict), $input->Inputs())) . '])',
            $input instanceof ClassListInput => $this->ClassList($input),
            $input instanceof TagNameInput => self::R . '::Tag(' . $this->Value($input->Name(), $strict) . ')',
            $input instanceof AttributeNameInput => self::R . '::AttrName(' . $this->Value($input->Name(), $strict) . ')',
            $input instanceof UrlInput => "new \\Acidtumbleweed\\Phpxe\\Assembly\\Variable\\Variables\\HtmlVariable(" . $this->Url($input) . ")",
            $input instanceof SpreadInput => "new \\Acidtumbleweed\\Phpxe\\Assembly\\Variable\\Variables\\HtmlVariable(" . $this->Spread($input) . ")",
            $input instanceof DynamicAttributeInput => "new \\Acidtumbleweed\\Phpxe\\Assembly\\Variable\\Variables\\HtmlVariable(" . $this->Attr($input) . ")",
            default => throw new CompileException('The native exporter does not support the input ' . get_class($input) . '; export with --format=php or --format=pxe instead.'),
        };
    }

    private function Variable(VariableInput $input, bool $strict): string
    {
        $strict = $strict && !$input->IsOptional();
        $name = $input->Name();
        $at = self::Literal($input->Location());
        $local = $this->Local($name);
        $fallback = $input->HasDefault()
            ? self::Literal($input->Default())
            : self::R . '::Undef($v, $g, ' . self::Literal($name) . ', ' . self::Literal($strict) . ", $at)";
        $expr = $local ?? '($v[' . self::Literal($name) . '] ?? $g[' . self::Literal($name) . "] ?? $fallback)";

        $path = $name;
        $full = $name . implode('', array_map(fn($k) => "[$k]", $input->Path()));
        foreach ($input->Path() as $key)
        {
            $path .= "[$key]";
            $t = '$t' . $this->counter++;
            $k = self::Literal($key);
            $expr = "((\\is_array($t = $expr) && isset({$t}[$k])) ? {$t}[$k] : " . self::R . "::Idx($t, $k, " . self::Literal($path) . ', ' . self::Literal($strict) . ", $at, " . self::Literal($full) . '))';
        }
        return $expr;
    }

    private function Condition(Condition $condition): string
    {
        $subject = $this->Value($condition->Subject(), false);
        $test = $condition->Operator() === null
            ? self::R . "::T($subject)"
            : self::R . "::Cmp($subject, " . $this->Value($condition->Operand(), false) . ', ' . self::Literal($condition->Operator()) . ')';
        return $condition->IsNegated() ? "!$test" : $test;
    }

    private function ClassList(ClassListInput $input): string
    {
        $toggles = [];
        foreach ($input->Toggles() as $name => $condition)
            $toggles[] = self::Literal((string)$name) . ' => ' . $this->Condition($condition);
        return self::R . '::Cls(' . $this->Value($input->Base()) . ', [' . implode(', ', $toggles) . '])';
    }

    /** A URL attribute's value, checked (see UrlInput). An escaped-markup expression. */
    private function Url(UrlInput $input): string
    {
        $parts = array_map(fn($part) => is_string($part) ? self::Literal($part) : $this->Output($part), $input->Parts());
        return self::R . '::Url(' . ($parts === [] ? "''" : implode(' . ', $parts)) . ')';
    }

    /** A name="value" pair whose name comes from a variable (see DynamicAttributeInput). An escaped-markup expression. */
    private function Attr(DynamicAttributeInput $input): string
    {
        $parts = array_map(fn($part) => is_string($part) ? self::Literal($part) : $this->Output($part), $input->Parts());
        return self::R . '::Attr(' . self::R . '::AttrName(' . $this->Value($input->Name()) . '), '
            . ($parts === [] ? "''" : implode(' . ', $parts)) . ', ' . self::Literal($input->Quote()) . ', ' . self::Literal($input->Element()) . ')';
    }

    private function Spread(SpreadInput $input): string
    {
        $source = $input->Source();
        return self::R . '::Spread(' . $this->Value($source, false) . ', ' . self::Literal($input->Exclusions()) . ', '
            . self::Literal($source->Name()) . ', ' . self::Literal(!$source->IsOptional()) . ', ' . self::Literal($source->Location()) . ')';
    }

    /** The PHP local holding a loop variable visible here, or null if the name comes from $v. */
    private function Local(string $name): ?string
    {
        for ($d = count($this->loops) - 1; $d >= 0; --$d)
            if (isset($this->loops[$d][$name]))
                return $this->loops[$d][$name];
        return null;
    }

    // endregion

    private static function LocalName(string $name, int $depth): string
    {
        return '$l' . $depth . '_' . preg_replace('/\W/', '_', $name) . '_' . substr(md5($name), 0, 4);
    }

    private static function Constant(IVariable $variable): string
    {
        $value = $variable->GetValue();
        if (is_object($value) || $variable instanceof \Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable)
            return '\\unserialize(' . self::Literal(serialize($variable instanceof \Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable ? $variable : $value)) . ')';
        return self::Literal($value);
    }

    private static function Literal(mixed $value): string
    {
        return var_export($value, true);
    }
}
