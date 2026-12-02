<?php

namespace Acidtumbleweed\Phpxe\Parser;

/**
 * A syntax error, reported with the line and column it occurred at.
 */
class ParseException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $sourceLine = 0,
        public readonly int $sourceColumn = 0,
        public readonly string $sourceName = ''
    )
    {
        $where = trim(($sourceName !== '' ? $sourceName : 'source') . ($sourceLine > 0 ? ":$sourceLine:$sourceColumn" : ''));
        parent::__construct("$message ($where)");
    }
}
