<?php

namespace Acidtumbleweed\Phpxe\Parser;

use Acidtumbleweed\Phpxe\Parser\Node\Attribute;
use Acidtumbleweed\Phpxe\Parser\Node\ElementClosure;
use Acidtumbleweed\Phpxe\Parser\Node\ElementNode;
use Acidtumbleweed\Phpxe\Parser\Node\INode;
use Acidtumbleweed\Phpxe\Parser\Node\TextNode;
use Acidtumbleweed\Phpxe\Parser\Value\InputValue;
use Acidtumbleweed\Phpxe\Parser\Value\IValue;
use Acidtumbleweed\Phpxe\Parser\Value\EscapedValue;
use Acidtumbleweed\Phpxe\Parser\Value\TextValue;

/**
 * Splits phpxe markup into a flat stream of text and element nodes.
 *
 * phpxe markup is HTML plus inputs: a delimited handle such as {name}, {post[title]} or {...rest} (see
 * {@see ParserOptions}). Inputs may be used as an element (<{name}> outputs a variable), as an element or attribute
 * name, or anywhere inside an attribute value ("/posts/{id}"). The parser has no knowledge of instructions or
 * components: it only reports what was authored and where.
 */
final class Parser
{
    private string $src = '';
    private int $len = 0;
    private int $pos = 0;
    private string $name = '';

    /** @var int[] Offsets of every line start, for line/column lookups. */
    private array $lines = [];

    /** @var INode[] */
    private array $nodes = [];
    private int $textStart = 0;

    public function __construct(
        private readonly ParserOptions $options = new ParserOptions()
    ) {}

    public function Options(): ParserOptions
    {
        return $this->options;
    }

    /**
     * @param string $source The markup to parse.
     * @param string $name   A name for error messages (usually the file path).
     * @return INode[]
     * @throws ParseException
     */
    public function Parse(string $source, string $name = ''): array
    {
        $this->src = $source;
        $this->len = strlen($source);
        $this->pos = 0;
        $this->name = $name;
        $this->nodes = [];
        $this->textStart = 0;
        $this->lines = [0];
        for ($i = strpos($source, "\n"); $i !== false; $i = strpos($source, "\n", $i + 1))
            $this->lines[] = $i + 1;

        while (($lt = strpos($this->src, '<', $this->pos)) !== false)
        {
            $this->pos = $lt;
            $next = $this->src[$lt + 1] ?? '';

            if (str_starts_with(substr($this->src, $lt, 4), '<!--'))
                $this->RawUntil('-->', 'Unterminated comment');
            elseif ($next === '!')
                $this->RawUntil('>', 'Unterminated declaration');
            elseif ($next === '?')
                throw $this->Error('PHP tags are not supported in phpxe markup; put logic in a component class or the back end', $lt);
            elseif ($next === '/' || ctype_alpha($next) || ($this->IsInputOpen($next) && $this->MatchInput($this->src, $lt + 1) !== null))
                $this->ParseElement();
            else
                $this->pos = $lt + 1; // A literal '<', e.g. "a < b"
        }

        $this->FlushText($this->len);
        return $this->nodes;
    }

    /**
     * Splits an attribute value into text and input segments, e.g. "btn {theme}" -> [Text("btn "), Input({}, theme)].
     *
     * @return IValue[]
     */
    public function ParseValue(string $value, ?array $delimiters = null): array
    {
        $segments = [];
        $text = '';
        $length = strlen($value);
        // Only a backslash or an opening delimiter can start something other than text: skip everything else at once.
        $interesting = '\\' . $this->OpeningCharacters($delimiters);

        for ($i = 0; $i < $length; ++$i)
        {
            $run = strcspn($value, $interesting, $i);
            if ($run > 0)
            {
                $text .= substr($value, $i, $run);
                $i += $run;
                if ($i >= $length)
                    break;
            }

            // \{name} prints {name}: a backslash only escapes what would otherwise be an input.
            if ($value[$i] === '\\' && $i + 1 < $length && $this->IsInputOpen($value[$i + 1], $delimiters)
                && ($escaped = $this->MatchInput($value, $i + 1, $delimiters)) !== null)
            {
                if ($text !== '')
                    $segments[] = new TextValue($text);
                $text = '';
                $segments[] = new EscapedValue(substr($value, $i + 1, $escaped[1] - $i));
                $i = $escaped[1];
                continue;
            }

            $input = $this->IsInputOpen($value[$i], $delimiters) ? $this->MatchInput($value, $i, $delimiters) : null;
            if ($input === null)
            {
                $text .= $value[$i];
                continue;
            }

            if ($text !== '')
                $segments[] = new TextValue($text);
            $text = '';
            $segments[] = $input[0];
            $i = $input[1];
        }

        if ($text !== '')
            $segments[] = new TextValue($text);

        return $segments;
    }

    /** The first character of every input delimiter pair (or of $only), as one string for strcspn(). */
    private function OpeningCharacters(?array $only): string
    {
        $characters = '';
        foreach ($this->options->inputs as $delimiters => $_)
            if ($only === null || in_array($delimiters, $only, true))
                $characters .= $delimiters[0];
        return $characters;
    }

    // region Elements

    private function ParseElement(): void
    {
        $start = $this->pos;
        $this->pos++; // '<'

        $closure = ElementClosure::Open;
        if ($this->Peek() === '/')
        {
            $closure = ElementClosure::End;
            $this->pos++;
        }

        $name = $this->ReadName(" \t\r\n/>");
        if ($name === null)
        {
            // "</ " or "<{" that isn't a valid input: treat the '<' as text.
            $this->pos = $start + 1;
            return;
        }

        $attributes = [];
        while (true)
        {
            $this->SkipWhitespace();
            $c = $this->Peek();

            if ($c === '')
                throw $this->Error("Unterminated tag <{$name->Raw()}>", $start);

            if ($c === '>')
            {
                $this->pos++;
                break;
            }

            if ($c === '/')
            {
                $this->pos++;
                if ($this->Peek() === '>')
                {
                    $this->pos++;
                    if ($closure === ElementClosure::Open)
                        $closure = ElementClosure::SelfClosing;
                    break;
                }
                continue;
            }

            if ($closure === ElementClosure::End)
                throw $this->Error("End tag </{$name->Raw()}> can not have attributes", $start);

            $attributes[] = $this->ParseAttribute($start);
        }

        $this->FlushText($start);
        $element = new ElementNode($name, $closure, $attributes, $this->PositionAt($start), substr($this->src, $start, $this->pos - $start));
        $this->nodes[] = $element;
        $this->textStart = $this->pos;

        if ($closure === ElementClosure::Open && $element->HasStaticName() && in_array(strtolower($element->Name()), $this->options->rawText, true))
            $this->SkipRawText(strtolower($element->Name()));
    }

    private function ParseAttribute(int $tagStart): Attribute
    {
        $name = $this->ReadName(" \t\r\n=/>");
        if ($name === null)
            throw $this->Error('Invalid attribute name', $this->pos);

        $this->SkipWhitespace();
        if ($this->Peek() !== '=')
            return new Attribute($name, null);

        $this->pos++;
        $this->SkipWhitespace();
        $quote = $this->Peek();

        if ($quote === '"' || $quote === "'")
        {
            $end = strpos($this->src, $quote, $this->pos + 1);
            if ($end === false)
                throw $this->Error("Unterminated attribute value for '{$name->Raw()}'", $this->pos);
            $raw = substr($this->src, $this->pos + 1, $end - $this->pos - 1);
            $this->pos = $end + 1;
        }
        else
        {
            $quote = '';
            $from = $this->pos;
            $this->pos += strcspn($this->src, " \t\r\n>", $this->pos);
            $raw = substr($this->src, $from, $this->pos - $from);
            if ($raw === '')
                throw $this->Error("Missing value for attribute '{$name->Raw()}'", $tagStart);
        }

        return new Attribute($name, $this->ParseValue($raw), $quote);
    }

    /**
     * Reads an element or attribute name: either an input ({name}, {...rest}, ...) or text up to one of $stop.
     */
    private function ReadName(string $stop): ?IValue
    {
        if ($this->IsInputOpen($this->Peek()))
        {
            $input = $this->MatchInput($this->src, $this->pos);
            if ($input !== null)
            {
                $this->pos = $input[1] + 1;
                return $input[0];
            }
        }

        $length = strcspn($this->src, $stop, $this->pos);
        if ($length === 0)
            return null;

        $name = substr($this->src, $this->pos, $length);
        $this->pos += $length;
        return new TextValue($name);
    }

    private function SkipRawText(string $element): void
    {
        $close = stripos($this->src, "</$element", $this->pos);
        $end = $close === false ? $this->len : $close;
        $this->AddRaw($this->pos, $end);
        $this->pos = $end;
    }

    // endregion

    // region Inputs

    /**
     * @param string[]|null $only Restrict to these delimiter pairs.
     */
    private function IsInputOpen(string $c, ?array $only = null): bool
    {
        if ($c === '')
            return false;
        foreach ($this->options->inputs as $delimiters => $_)
            if ($delimiters[0] === $c && ($only === null || in_array($delimiters, $only, true)))
                return true;
        return false;
    }

    /**
     * Matches an input starting at $at in $subject.
     * @return array{0: InputValue, 1: int}|null The input and the offset of its closing delimiter.
     */
    private function MatchInput(string $subject, int $at, ?array $only = null): ?array
    {
        foreach ($this->options->inputs as $delimiters => $pattern)
        {
            if ($subject[$at] !== $delimiters[0] || ($only !== null && !in_array($delimiters, $only, true)))
                continue;

            $close = strpos($subject, $delimiters[1], $at + 1);
            if ($close === false)
                continue;

            $handle = substr($subject, $at + 1, $close - $at - 1);
            if ($handle !== '' && preg_match($pattern, $handle))
                return [new InputValue($delimiters, trim($handle)), $close];
        }
        return null;
    }

    // endregion

    // region Reading

    private function Peek(): string
    {
        return $this->src[$this->pos] ?? '';
    }

    private function SkipWhitespace(): void
    {
        $this->pos += strspn($this->src, " \t\r\n", $this->pos);
    }

    /** Emits everything from the current position through $terminator as one raw text node. */
    private function RawUntil(string $terminator, string $error): void
    {
        $end = strpos($this->src, $terminator, $this->pos + 1);
        if ($end === false)
            throw $this->Error($error, $this->pos);
        $start = $this->pos;
        $this->pos = $end + strlen($terminator);
        $this->AddRaw($start, $this->pos);
    }

    private function AddRaw(int $start, int $end): void
    {
        $this->FlushText($start);
        if ($end > $start)
            $this->nodes[] = new TextNode(substr($this->src, $start, $end - $start), $this->PositionAt($start), null, true);
        $this->textStart = $end;
    }

    private function FlushText(int $until): void
    {
        if ($until > $this->textStart)
        {
            $text = substr($this->src, $this->textStart, $until - $this->textStart);
            $this->nodes[] = new TextNode($text, $this->PositionAt($this->textStart), $this->ParseValue($text, $this->options->textInputs));
        }
        $this->textStart = max($this->textStart, $until);
    }

    private function PositionAt(int $offset): Position
    {
        // Binary search for the last line start <= $offset.
        $lo = 0;
        $hi = count($this->lines) - 1;
        while ($lo < $hi)
        {
            $mid = ($lo + $hi + 1) >> 1;
            if ($this->lines[$mid] <= $offset)
                $lo = $mid;
            else
                $hi = $mid - 1;
        }
        return new Position($offset, $lo + 1, $offset - $this->lines[$lo] + 1);
    }

    private function Error(string $message, int $offset): ParseException
    {
        $position = $this->PositionAt($offset);
        return new ParseException($message, $position->line, $position->column, $this->name);
    }

    // endregion
}
