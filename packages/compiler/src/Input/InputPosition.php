<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input;

/**
 * Where an input was authored; some inputs render differently depending on it.
 */
enum InputPosition
{
    /** <[Name]> */
    case Text;
    /** <[Tag] ...> */
    case ElementName;
    /** <div (*)> */
    case AttributeName;
    /** <div class="[Theme]"> */
    case AttributeValue;
}
