<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser;

/**
 * Represents an element from HTML markup that includes
 * a name and potentially, an associative array of attributes
 * where each of its values are stored as a string if one is defined
 * or true, so it can be known it exists.
 */
final class ParsedElement
{
    private int $attributeCount = 0;

    /**
     * The primary constructor for ParsedElements, requiring their
     * data up front because these serve more as a readonly container
     * of data that can be used externally by other systems.
     * @param string $name
     * @param ParsedElementType $type
     * @param array $attributes
     * @param int $start
     * @param int $end
     */
    public function __construct(
        private readonly string            $name,
        private readonly ParsedElementType $type,
        private readonly array             $attributes,
        private readonly int               $start,
        private readonly int               $end
    )
    {
        $this->attributeCount = count(array_keys($this->attributes));
    }

    /**
     * Returns the name of this element.
     * @return string
     */
    public function Name(): string { return $this->name; }

    /**
     * Returns the element type (Singular, Begin, End)
     * @return ParsedElementType
     */
    public function Type(): ParsedElementType { return $this->type; }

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
     * @return mixed
     */
    public function GetAttribute(string $name): mixed
    {
        if (!$this->HasAttribute($name)) return null;

        return $this->attributes[$name];
    }

    /**
     * Get the current number of attributes in this element.
     * @return int
     */
    public function GetAttributeCount(): int
    {
        return $this->attributeCount;
    }

    /**
     * Get the name of an attribute at the specified index.
     * @param int $index
     * @return string|false
     */
    public function GetAttributeNameAtIndex(int $index): string|false
    {
        return array_keys($this->attributes)[$index];
    }
}
