<?php

namespace Acidtumbleweed\Jetson\Compiler\Stack;

/**
 * The core interface Stack Map classes that can push
 * and pop objects of mixed types into various buckets.
 * These are primarily used to interface with compiler
 * stacks which perform operations and keep track of various
 * states and layers.
 */
interface IStackMap
{
    /**
     * Checks the last stack type that was pushed to.
     * @return CompilerStacks|false
     */
    function LastStack(): CompilerStacks|false;
    /**
     * Checks the last type that was popped from this stack.
     * @return CompilerStacks|false
     */
    function LastPoppedStack(): CompilerStacks|false;

    /**
     * Checks to see if the id in a given bucket is the current end.
     * @param string|int $key
     * @param string|int $id
     * @return bool
     */
    function IsEnd(string|int $key, string|int $id): bool;

    /**
     * Pushes a new value with a given id into a bucket with the given key.
     * @param string|int $key
     * @param string|int $id
     * @param mixed $entry
     * @return bool
     */
    function Push(string|int $key, string|int $id, mixed $entry): bool;

    /**
     * Pops the ending object from the bucket of the specified key and returns its value.
     * @param string|int $key
     * @return CompilerStackEntry|false
     */
    function Pop(string|int $key): CompilerStackEntry|false;

    /**
     * Returns a reference to the ending object in the bucket of the specified key.
     * @param string|int $key
     * @return CompilerStackEntry|false
     */
    function Peek(string|int $key): CompilerStackEntry|false;

    /**
     * From the top of the stack, peek at the element at the specified level. The default level
     * is 0, or the top of the stack.
     * @param string|int $key
     * @param int $level
     * @return CompilerStackEntry|false
     */
    function PeekLevel(string|int $key, int $level): CompilerStackEntry|false;

    /**
     * Returns the number of objects in the bucket of the specified key.
     * @param string|int $key
     * @return int
     */
    function Count(string|int $key): int;
}
