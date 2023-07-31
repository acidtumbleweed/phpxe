<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser\Elements;

/**
 * A parsed element can have various types depending on how
 * it was closed or if it wasn't at all.
 */
enum ElementClosure: int
{
    /**
     * <Element />
     * An element that both begins and ends with its declaration.
     */
    case Single = 0;
    /**
     * <Element>...
     * An element that begins but does not end, so that its children may be nested.
     */
    case Open = 1;
    /**
     * ...</Element>
     * An element that declare the end to an element that has started previously, so no more children may be nested to it.
     */
    case End = 2;
}
