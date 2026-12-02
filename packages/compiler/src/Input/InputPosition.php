<?php

namespace Acidtumbleweed\Phpxe\Compiler\Input;

/**
 * Where an input was authored; some inputs render differently depending on it.
 */
enum InputPosition
{
    /** {name} in text, or <{name}> */
    case Text;
    /** <{tag} ...> */
    case ElementName;
    /** <div {...rest}> */
    case AttributeName;
    /** <div class="{theme}"> */
    case AttributeValue;
}
