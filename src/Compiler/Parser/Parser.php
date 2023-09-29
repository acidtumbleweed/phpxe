<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser;

use Acidtumbleweed\Jetson\Assembly\Attributes\DynamicElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Attributes\ElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Element\ElementClosure;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Input\IInputStatic;
use Acidtumbleweed\Jetson\Assembly\Input\Inputs\GenericVariableInput;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
use Acidtumbleweed\Jetson\Compiler\Input\IInputParser;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Stats\CompileTaskStats;
use Acidtumbleweed\Jetson\Compiler\Variable\VariableGuesser;

/**
 * The primary implementation of the IParser interface
 * and defines the functionality for parsing text & html.
 */
final class Parser implements IParser
{
    /**
     * @var int Keeps track of the length of the input markup
     */
    private int $length;

    /**
     * @var int Keeps track of the current read position of the parser
     */
    private int $head = -1;

    /**
     * The primary constructor requiring valid html markup or text to
     * be processed by the parser.
     * @param string $source
     * @param IInputParser $inputs
     */
    public function __construct(
        private readonly string $source,
        private readonly IInputParser $inputs
    )
    {
        $this->length = strlen($this->source);
    }

    /**
     * @inheritDoc
     */
    public function Length(): int
    {
        return $this->length;
    }

    /**
     * @inheritDoc
     */
    public function Head(): int
    {
        return $this->head;
    }

    /**
     * @inheritDoc
     */
    public function IsEnd(): bool
    {
        return $this->Head() >= $this->Length();
    }

    /**
     * @inheritDoc
     */
    public function Current(): string|false
    {
        if ($this->IsEnd()) return false;
        return $this->source[$this->Head()];
    }

    /**
     * @inheritDoc
     */
    public function Peek(): string|false
    {
        $peek = 1+$this->Head();
        if ($peek >= $this->Length()) return false;
        return $this->source[$peek];
    }

    /**
     * @inheritDoc
     */
    public function Next(): string|false
    {
        if ($this->IsEnd()) return false;
        ++$this->head;
        return $this->Current();
    }

    /**
     * @inheritDoc
     */
    public function ToNext(string $pattern, bool $fromCurrent): int|false
    {
        if ($fromCurrent)
        {
            if (strstr($pattern, $this->Current())) return $this->Head();
        }
        do
        {
            $c = $this->Next();
            if ($c === false) return false;
            if (strstr($pattern, $c)) return $this->Head();
        }
        while(true);
    }

    /**
     * @inheritDoc
     */
    public function ToNextWhitespace(bool $fromCurrent, ?string $escape = null): int|false
    {
        if ($fromCurrent)
        {
            if (ctype_space($this->Current())) return $this->Head();
            if ($escape != null && strstr($escape, $this->Current())) return $this->Head();
        }
        do
        {
            $next = $this->Next();
            if ($next === false) return false;
            if (ctype_space($next)) return $this->Head();
            if ($escape != null && strstr($escape, $next)) return $this->Head();
        }
        while(true);
    }

    /**
     * @inheritDoc
     */
    public function ToNextNonWhitespace(bool $fromCurrent, ?string $escape = null): int|false
    {
        $useEscape = !empty($escape);

        if ($fromCurrent)
        {
            if (!ctype_space($this->Current())) return $this->Head();
            if ($escape != null && strstr($escape, $this->Current())) return $this->Head();
        }

        do
        {
            $next = $this->Next();
            if ($next === false) return false;
            if (!ctype_space($next)) return $this->Head();
            if ($useEscape && strstr($escape, $next)) return $this->Head();
        }
        while(true);
    }

    /**
     * @inheritDoc
     */
    public function ToNextNewLine(bool $fromCurrent, ?string $escape = null): int|false
    {
        if ($fromCurrent)
        {
            if (!strstr($this->Current(), PHP_EOL)) return $this->Head();
            if ($escape != null && strstr($escape, $this->Current())) return $this->Head();
        }
        do
        {
            $next = $this->Next();
            if ($next === false) return false;
            if (!strstr($next, PHP_EOL)) return $this->Head();
            if ($escape != null && strstr($escape, $next)) return $this->Head();
        }
        while(true);
    }

    /**
     * @inheritDoc
     */
    public function NextWord(bool $fromCurrent, string $escape = ''): string|false
    {
        $useEscape = !empty($escape);

        $index = $this->ToNextNonWhitespace($fromCurrent, $escape);

        if ($index === false) return false;

        $string = $this->Current();

        do
        {
            $next = $this->Next();
            if ($next === false) return false;
            if (ctype_space($next)) return $string;
            if ($useEscape && strstr($escape, $next)) return $string;
            $string .= $next;
        }
        while(true);
    }

    /**
     * @inheritDoc
     */
    public function TextUntil(bool $fromCurrent, string $escape): string|false
    {
        if ($fromCurrent)
            $string = $this->Current();
        else
            $string = $this->Next();

        if ($string === false) return false;
        if (strstr($string, $escape)) return '';

        do
        {
            $next = $this->Next();
            if ($next === false) return false;
            if (strstr($next, $escape)) return $string;
            $string .= $next;
        }
        while(true);
    }

    private static bool $parsingAttributeQuotes = false;

    public static function ParsingAttributeQuotes(): bool
    {
        return Parser::$parsingAttributeQuotes;
    }

    /**
     * @inheritDoc
     */
    public function NextParsedElement(bool $fromCurrent, CompileTaskStats $stats): ParsedElement|false
    {
        $start = $this->ToNext('<', $fromCurrent);

        if ($start === false) return false;

        $end = $start;

        // Keep track of the parsed type
        $type = ElementClosure::Open;

        // Check to see if this is an end element
        $first = $this->ToNextNonWhitespace(false);

        if ($first === false) return false;

        if (strcmp($this->Current(), '/') == 0)
            $type = ElementClosure::End;

        // First read the name
        $name = $this->NextWord($type != ElementClosure::End, "/>");

        if ($name === false) return false;

        $ignoreAttributes = false;

        switch ($this->Current())
        {
            case '/':
                $ignoreAttributes = true;
                $elementEnd = $this->ToNext('>', false);
                if ($elementEnd === false)
                    return false;
                $end = $this->Head();
                $type = ElementClosure::Single;
                break;

            case '>':
                $ignoreAttributes = true;
                $end = $this->Head();
                break;
        }

        $attributes = [];
        $attributesDynamic = [];
        $firstAttribute = false;

        // Then read in any tags and their values
        if (!$ignoreAttributes)
        {
            do
            {
                if (!$firstAttribute)
                {
                    $firstAttribute = true;

                    $attribute = $this->NextWord(false, "=/>");

                    if (strcmp('/', trim($attribute)) == 0)
                    {
                        $type = ElementClosure::Single;
                        if ($this->ToNext('>', true) === false)
                            return false;
                        $end = $this->Head();
                        break;
                    }
                }
                else
                {
                    if ($this->Next() === false)
                        return false;

                    switch ($this->Current())
                    {
                        case '/':
                            if ($this->ToNext('>', false) === false)
                                return false;
                            $end = $this->Head();
                            break 2;

                        case '>':
                            $end = $this->Head();
                            break 2;
                    }

                    $this->ToNextNonWhitespace(true, "=/>");

                    $attribute = $this->NextWord(true, "=/>");
                }

                if ($attribute === false)
                    break;

                switch ($this->Current())
                {
                    // This attribute has a value
                    case '=':
                        {
                            // First, find the beginning of the value
                            $valStart = $this->ToNext('"', false);

                            if ($valStart === false)
                                return false;

                            Parser::$parsingAttributeQuotes = true;

                            // Then read in the content
                            $valContent = $this->TextUntil(false, '"');

                            if ($valContent === false)
                                return false;

                            // Store the value for the attribute
                            if (!$this->_AddAttribute($attributes, $attributesDynamic, $attribute, $valContent, $stats))
                                return false;

                            Parser::$parsingAttributeQuotes = false;
                        }
                        break;

                    // This attribute has no value and has ended the tag as singular
                    case '/':
                        {
                            $type = ElementClosure::Single;
                            $elementEnd = $this->ToNext('>', false);
                            if ($elementEnd === false)
                                return false;
                            if (!$this->_AddAttribute($attributes, $attributesDynamic, $attribute, true, $stats))
                                return false;
                            $end = $this->Head();
                        }
                        break 2;

                    // We reached the end of the tag
                    case '>':
                        if (!$this->_AddAttribute($attributes, $attributesDynamic, $attribute, true, $stats))
                            return false;
                        $end = $this->Head();
                        break 2;

                    // We found whitespace, so just register the attribute as existing
                    default:
                        $attributes[$attribute] = true;
                        break;
                }
            }
            while(true);
        }

        $nameInput = $this->GetInputFromString($name);

        if (!($nameInput instanceof IInput))
            return false;

        if ($nameInput instanceof IInputStatic)
            $stats->AddStaticInput();
        else
            $stats->AddDynamicInput();

        return new ParsedElement($nameInput, $type, $attributes, $attributesDynamic, $start, $end);
    }

    /**
     * @inheritDoc
     */
    public function GetInputFromString(string $source): IInput|false
    {
        // It's very possible this isn't an input we need to parse but check to see if it is
        $potential = $this->inputs->Parse($source);

        // If it's not, return the source as static text and assume that's what it was meant for
        // otherwise the included markup should indicate a bug with the input pattern not being defined
        if ($potential === false)
            return new GenericVariableInput(VariableGuesser::Create($source));

        return $potential;
    }

    /**
     * Private utility function that assists with addition of attributes for elements.
     * Element attributes may be represented by an input.
     * @param array $arrStatic
     * @param array $arrDynamic
     * @param string $name
     * @param string|true $value
     * @param CompileTaskStats $stats
     * @return bool
     */
    private function _AddAttribute(array& $arrStatic, array& $arrDynamic, string $name, string|bool $value, CompileTaskStats $stats): bool
    {
        $nameInput = $this->GetInputFromString($name);

        if ($nameInput instanceof IInputStatic)
            $stats->AddStaticInput();
        else
            $stats->AddDynamicInput();

        if ($nameInput === false)
            return false;
        elseif ($value === true)
            $valueInput = true;
        else
        {
            // The value can be an array, need to break it out
            $valueTokens = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY);

            if ($valueTokens === false)
                return false;

            $valueInput = [];

            // Foreach token, parse it into an input, this is how Jetson allows you to string
            // multiple inputs in an attribute value
            foreach ($valueTokens as $token)
            {
                $tokenInput = $this->GetInputFromString($token);

                if ($tokenInput instanceof IInputStatic)
                    $stats->AddStaticInput();
                else
                    $stats->AddDynamicInput();

                $valueInput []= $tokenInput;
            }
        }

        // If static, we will never need to process the element input
        if ($nameInput instanceof IInputStatic)
            $arrStatic[$name] = new ElementAttribute($valueInput);
        // Otherwise, we will need to fetch the name/value inputs at request-time
        elseif ($nameInput instanceof IInputDynamic)
            $arrDynamic []= new DynamicElementAttribute($nameInput, new ElementAttribute($valueInput));
        // No idea what this could be, all inputs need to be either Static or Dynamic
        else
            return false;

        return true;
    }
}
