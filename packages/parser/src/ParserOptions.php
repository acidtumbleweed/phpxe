<?php

namespace Acidtumbleweed\Phpxe\Parser;

/**
 * Configures which delimiters mark an input and which elements contain raw text.
 */
final class ParserOptions
{
    /**
     * @param array<string, string> $inputs    Two-character delimiter pair => regex the handle must match.
     *                                          A bracketed token whose handle doesn't match stays plain text.
     * @param string[]              $rawText   Elements whose content is passed through untouched.
     */
    public function __construct(
        public array $inputs = [
            // [Name] - named variable
            '[]' => '/^[A-Za-z_][\w.\-]*$/',
            // {field} - field of the current foreach item, {.} is the item itself
            '{}' => '/^(\.|[A-Za-z_][\w.\-]*|\d+)$/',
            // (name), (a, b), (*), (* - a, b) - component attributes
            '()' => '/^\s*(\*(\s*-\s*[\w\-:]+(\s*,\s*[\w\-:]+)*)?|[\w\-:]+(\s*,\s*[\w\-:]+)*)\s*$/',
        ],
        public array $rawText = ['script', 'style'],
    ) {}

    public function WithInput(string $delimiters, string $handlePattern): self
    {
        if (strlen($delimiters) !== 2)
            throw new \InvalidArgumentException('Input delimiters must be exactly two characters, e.g. "[]".');
        $clone = clone $this;
        $clone->inputs[$delimiters] = $handlePattern;
        return $clone;
    }
}
