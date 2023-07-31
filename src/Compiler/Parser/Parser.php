<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser;

use Acidtumbleweed\Jetson\Compiler\Parser\Attributes\DynamicElementAttribute;
use Acidtumbleweed\Jetson\Compiler\Parser\Attributes\ElementAttribute;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ElementClosure;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Shared\Input\IInput;
use Acidtumbleweed\Jetson\Shared\Input\Inputs\TextInput;

/**
 * The primary implementation of the IParser interface
 * and defines the functionality for parsing text & html.
 */
final class Parser implements IParser
{
    /**
     * @var int Keeps track of the length of the input markup
     */
    private int $_length;

    /**
     * @var int Keeps track of the current read position of the parser
     */
    private int $_head = -1;

    /**
     * The primary constructor requiring valid html markup or text to
     * be processed by the parser.
     * @param string $source
     */
    public function __construct(
        private readonly string $source
    )
    {
        $this->_length = strlen($this->source);
    }

    /**
     * @inheritDoc
     */
    function Length(): int
    {
        return $this->_length;
    }

    /**
     * @inheritDoc
     */
    function Head(): int
    {
        return $this->_head;
    }

    /**
     * @inheritDoc
     */
    function IsEnd(): bool
    {
        return $this->Head() >= $this->Length();
    }

    /**
     * @inheritDoc
     */
    function Current(): string|false
    {
        if ($this->IsEnd()) return false;
        return $this->source[$this->Head()];
    }

    /**
     * @inheritDoc
     */
    function Peek(): string|false
    {
        $peek = 1+$this->Head();
        if ($peek >= $this->Length()) return false;
        return $this->source[$peek];
    }

    /**
     * @inheritDoc
     */
    function Next(): string|false
    {
        if ($this->IsEnd()) return false;
        ++$this->_head;
        return $this->Current();
    }

    /**
     * @inheritDoc
     */
    function ToNext(string $pattern, bool $fromCurrent): int|false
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
    function ToNextWhitespace(bool $fromCurrent, ?string $escape = null): int|false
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
    function ToNextNonWhitespace(bool $fromCurrent, ?string $escape = null): int|false
    {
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
            if ($escape != null && strstr($escape, $next)) return $this->Head();
        }
        while(true);
    }

    /**
     * @inheritDoc
     */
    function ToNextNewLine(bool $fromCurrent, ?string $escape = null): int|false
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
    function NextWord(bool $fromCurrent, string $escape = ''): string|false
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
    function TextUntil(bool $fromCurrent, string $escape): string|false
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

    /**
     * @inheritDoc
     */
    function NextParsedElement(bool $fromCurrent): ParsedElement|false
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
                    return false;

                switch ($this->Current())
                {
                    // This attribute has a value
                    case '=':
                        {
                            // First, find the beginning of the value
                            $valStart = $this->ToNext('"', false);

                            if ($valStart === false)
                                return false;

                            // Then read in the content
                            $valContent = $this->TextUntil(false, '"');

                            if ($valContent === false)
                                return false;

                            // Store the value for the attribute
                            if (!$this->_AddAttribute($attributes, $attributesDynamic, $attribute, $valContent))
                                return false;
                        }
                        break;

                    // This attribute has no value and has ended the tag as singular
                    case '/':
                        {
                            $type = ElementClosure::Single;
                            $elementEnd = $this->ToNext('>', false);
                            if ($elementEnd === false)
                                return false;
                            if (!$this->_AddAttribute($attributes, $attributesDynamic, $attribute, true))
                                return false;
                            $end = $this->Head();
                        }
                        break 2;

                    // We reached the end of the tag
                    case '>':
                        if (!$this->_AddAttribute($attributes, $attributesDynamic, $attribute, true))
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

        return new ParsedElement($nameInput, $type, $attributes, $attributesDynamic, $start, $end);
    }

    /**
     * @inheritDoc
     */
    function GetInputFromString(string $source): IInput|false
    {
        return new TextInput($source);
    }

    /**
     * Private utility function that assists with addition of attributes for elements.
     * Element attributes may be represented by an input.
     * @param array $arrStatic
     * @param array $arrDynamic
     * @param string $name
     * @param string|true $value
     * @return bool
     */
    private function _AddAttribute(array& $arrStatic, array& $arrDynamic, string $name, string|bool $value): bool
    {
        $nameInput = $this->GetInputFromString($name);

        if ($nameInput === false)
            return false;
        elseif ($value === true)
            $valueInput = true;
        else
            $valueInput = $this->GetInputFromString($value);

        $attr = new ElementAttribute($valueInput);

        // If static, we will never need to process the element input
        if ($nameInput instanceof TextInput)
            $arrStatic[$name] = $attr;
        // Otherwise, we will need to fetch the name/value inputs at request-time
        else
            $arrDynamic []= new DynamicElementAttribute($nameInput, $attr);

        return true;
    }
}
