<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser;

use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Compiler\Parser\Elements\ParsedElement;
use Acidtumbleweed\Jetson\Compiler\Stats\CompileTaskStats;

/**
 * The core interface for a text/HTML parsing class
 * that can read character by character, word by word or
 * element by element.
 */
interface IParser
{
    /**
     * Returns the length of the source markup string.
     * @return int
     */
    function Length(): int;

    /**
     * Returns the current read position of the parser.
     * @return int
     */
    function Head(): int;

    /**
     * Checks to see if the parser is at its end.
     * @return bool
     */
    function IsEnd(): bool;

    /**
     * Returns the current character the parser is positioned at
     * or false if the position is invalid or the parser is at its end.
     * @return string|false
     */
    function Current(): string|false;

    /**
     * Returns the character after the current if it is withing valid
     * range or false otherwise. This does not move the head.
     * @return string|false
     */
    function Peek(): string|false;

    /**
     * Reads the next character in the source markup and then returns the
     * current character or false if an error occurred.
     * @return string|false
     */
    function Next(): string|false;

    /**
     * Reads the next character until it matches the pattern or hits the
     * end. Returns the index of the first pattern character hit or
     * false if an error occurred, or it parsed to the end without finding
     * a pattern to terminate.
     * @param string $pattern
     * @param bool $fromCurrent
     * @return int|false
     */
    function ToNext(string $pattern, bool $fromCurrent): int|false;

    /**
     * Reads to the next whitespace character (new line, space, tab) or
     * hits the end. Returns the index of the first whitespace character hit or
     * false if an error occurred, or it parsed to the end without finding
     * a whitespace character to terminate.
     * @param bool $fromCurrent
     * @return int|false
     */
    function ToNextWhitespace(bool $fromCurrent): int|false;

    /**
     * Reads to the next non-whitespace character (new line, space, tab) or
     * hits the end. Returns the index of the first non-whitespace character hit or
     * false if an error occurred, or it parsed to the end without finding
     * a non-whitespace character to terminate.
     * @param bool $fromCurrent
     * @return int|false
     */
    function ToNextNonWhitespace(bool $fromCurrent): int|false;

    /**
     * Reads to the next new line character or hits the end.
     * Returns the index of the first new line character hit or
     * false if an error occurred, or it parsed to the end without finding
     * a new line character to terminate.
     * @param bool $fromCurrent
     * @return int|false
     */
    function ToNextNewLine(bool $fromCurrent): int|false;

    /**
     * Reads an entire block of text until an escape character is met
     * or false if an error occurred, or it parsed to the end without finding
     * a character to terminate on.
     * @param bool $fromCurrent
     * @param string $escape
     * @return string|false
     */
    function TextUntil(bool $fromCurrent, string $escape): string|false;

    /**
     * Reads the next word or false if it failed to find one.
     * A word is defined as a contiguous line of text that is surrounded by whitespace
     * and/or defined terminating characters.
     * @param bool $fromCurrent
     * @param string $escape
     * @return string|false
     */
    function NextWord(bool $fromCurrent, string $escape = ''): string|false;

    /**
     * Reads the next element within expected HTML markup. Returns a valid ParsedElement
     * or false if it failed to parse one.
     * @param bool $fromCurrent
     * @param CompileTaskStats $stats
     * @return ParsedElement|false
     */
    function NextParsedElement(bool $fromCurrent, CompileTaskStats $stats): ParsedElement|false;

    /**
     * Attempts to create an IInput from the input string source. If an input pattern isn't found, this should
     * return the input string as a GenericVariableInput.
     * @param string $source
     * @return IInput|false
     */
    function GetInputFromString(string $source): IInput|false;
}
