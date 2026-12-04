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
     * @param string[]              $rawText    Elements whose content is passed through untouched.
     * @param string[]              $textInputs Delimiter pairs that are also recognized in text content.
     */
    public function __construct(
        public array $inputs = [
            // {name}, {name[key][0]}, {name?} - a variable, optionally indexed, optionally optional
            // ({name?[key]} is the same as {name[key]?})
            // {...rest}, {...attributes}, {...map} - spread a map as attributes: <button {...rest}>
            '{}' => '/^(\.\.\.)?[A-Za-z_][\w\-]*\??(\[[^\[\]{}<>"\'\s][^\[\]{}<>"\']*\])*\??$/',
        ],
        public array $rawText = ['script', 'style'],
        // Inputs recognized in text content ("Hello {name}"). Others only work as names and attribute values.
        public array $textInputs = ['{}'],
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
