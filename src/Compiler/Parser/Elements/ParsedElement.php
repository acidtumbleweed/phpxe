<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser\Elements;

use Acidtumbleweed\Jetson\Assembly\Attributes\DynamicElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Attributes\ElementAttribute;
use Acidtumbleweed\Jetson\Assembly\Element\ElementClosure;
use Acidtumbleweed\Jetson\Assembly\Input\IInput;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Exception;

/**
 * Represents an element from HTML markup that includes
 * a name and potentially, an associative array of attributes
 * where each of its values are stored as a string if one is defined
 * or true, so it can be known it exists.
 */
final class ParsedElement
{
    /**
     * The primary constructor for ParsedElements, requiring their
     * data up front because these serve more as a readonly container
     * of data that can be used externally by other systems.
     * @param IInput $name
     * @param ElementClosure $closure
     * @param ElementAttribute[] $attributes
     * @param DynamicElementAttribute[] $attributesDynamic
     * @param int $start
     * @param int $end
     */
    public function __construct(
        private readonly IInput         $name,
        private readonly ElementClosure $closure,
        private readonly array          $attributes,
        private readonly array          $attributesDynamic,
        private readonly int            $start,
        private readonly int            $end
    ) {}

    /**
     * Returns the name of this element.
     * @return string
     * @throws Exception
     */
    public function Name(): string { return InputFetcher::StaticOrHandle($this->name); }

    /**
     * Returns the input for this element's name.
     * @return IInput
     */
    public function NameInput(): IInput { return $this->name; }

    /**
     * Returns the element type (Singular, Begin, End)
     * @return ElementClosure
     */
    public function Closure(): ElementClosure { return $this->closure; }

    /**
     * Returns the starting index this element was parsed at.
     * @return int
     */
    public function Start(): int { return $this->start; }

    /**
     * Returns the ending index where this element was parsed at.
     * @return int
     */
    public function End(): int { return $this->end; }

    /**
     * Returns the array of attributes contained by this element.
     * @return array
     */
    public function Attributes(): array { return $this->attributes; }

    /**
     * Returns the array of dynamic attributes contained by this element.
     * @return array
     */
    public function DynamicAttributes(): array { return $this->attributesDynamic; }

    /**
     * Checks to see if an attribute exists by name.
     * @param string $name
     * @return bool
     */
    public function HasAttribute(string $name): bool
    {
        return array_key_exists($name, $this->attributes);
    }

    /**
     * Returns the value for the attribute specified by name if
     * it exists, null otherwise. An attribute with no value will
     * always equal true.
     * @param string $name
     * @return ElementAttribute|false
     */
    public function GetAttribute(string $name): ElementAttribute|false
    {
        if (!$this->HasAttribute($name))
            return false;

        return $this->attributes[$name];
    }

    /**
     * Returns the number of attributes contained by this element, with the ability to specify between
     * static, dynamic or both by default.
     * @param bool $static
     * @param bool $dynamic
     * @return int
     */
    public function AttributeCount(bool $static = true, bool $dynamic = true): int
    {
        return ($static ? count($this->attributes) : 0) + ($dynamic ? count($this->attributesDynamic) : 0);
    }
}
