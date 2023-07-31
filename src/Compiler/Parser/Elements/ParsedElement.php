<?php

namespace Acidtumbleweed\Jetson\Compiler\Parser\Elements;

use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Compiler\Parser\Attributes\DynamicElementAttribute;
use Acidtumbleweed\Jetson\Compiler\Parser\Attributes\ElementAttribute;
use Acidtumbleweed\Jetson\Shared\Input\IInput;
use Acidtumbleweed\Jetson\Shared\Input\IInputContext;
use Acidtumbleweed\Jetson\Shared\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Shared\Input\IInputStatic;
use Acidtumbleweed\Jetson\Shared\Input\InputFetcher;
use Exception;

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
        private array                   $attributes,
        private readonly array          $attributesDynamic,
        private readonly int            $start,
        private readonly int            $end
    )
    {
        $this->attributeCount = count(array_keys($this->attributes)) + count($this->attributesDynamic);
    }

    /**
     * Request-time initialization that polls the required data for this parsed element.
     * @param IAssemblyContext $asm
     * @return bool
     */
    public function Initialize(IAssemblyContext $asm): bool
    {
        return $this->_InitializeDynamicAttributes($asm->InputContext());
    }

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

    /**
     * @throws Exception
     */
    public function GetNameOrHandle(): string
    {
        if ($this->name instanceof IInputStatic)
            return (string)$this->name->GetStatic();
        elseif ($this->name instanceof IInputDynamic)
            return $this->name->GetHandle();

        throw new Exception('[FATAL] Invalid name input detected.');
    }

    /**
     * For each dynamic attribute, we need to initialize them given the current input context and
     * the data made available to us.
     * @param IInputContext $context
     * @return bool
     */
    private function _InitializeDynamicAttributes(IInputContext $context): bool
    {
        if (count($this->attributesDynamic) == 0)
            return false;

        foreach ($this->attributesDynamic as $attr)
        {
            if (!$attr instanceof DynamicElementAttribute)
                return false;

            $name = $attr->name->GetValue($context);

            if ($name === false)
                return false;

            $this->attributes[$name] = $attr->attribute;
        }

        unset($this->attributesDynamic);

        return true;
    }
}
