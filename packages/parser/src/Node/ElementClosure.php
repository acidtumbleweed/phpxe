<?php

namespace Acidtumbleweed\Phpxe\Parser\Node;

enum ElementClosure
{
    /** <element> */
    case Open;
    /** <element /> */
    case SelfClosing;
    /** </element> */
    case End;
}
