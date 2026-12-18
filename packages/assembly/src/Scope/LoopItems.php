<?php

namespace Acidtumbleweed\Phpxe\Assembly\Scope;

/**
 * The items of a <foreach> over a Traversable whose keys an array can't hold: a generator yielding the same key
 * twice, or objects as keys. Iterating gives every key => item pair as the Traversable produced them, and count()
 * works, so a loop (interpreted or natively compiled) treats it exactly like an array of items.
 */
final class LoopItems implements \IteratorAggregate, \Countable
{
    /** @param array<int, array{0: mixed, 1: mixed}> $pairs [key, item] in order. */
    public function __construct(private array $pairs) {}

    /**
     * An array when the Traversable's keys fit one (unique ints and strings), else a LoopItems with every pair.
     */
    public static function From(\Traversable $items): array|self
    {
        $array = [];
        $pairs = [];
        $fits = true;
        foreach ($items as $key => $item)
        {
            $pairs[] = [$key, $item];
            if ($fits && (is_int($key) || is_string($key)) && !array_key_exists($key, $array))
                $array[$key] = $item;
            else
                $fits = false;
        }
        return $fits ? $array : new self($pairs);
    }

    public function getIterator(): \Generator
    {
        foreach ($this->pairs as [$key, $item])
            yield $key => $item;
    }

    public function count(): int
    {
        return count($this->pairs);
    }
}
