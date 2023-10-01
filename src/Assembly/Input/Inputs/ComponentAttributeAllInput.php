<?php

namespace Acidtumbleweed\Jetson\Assembly\Input\Inputs;

use Acidtumbleweed\Jetson\Assembly\Collection\CollectionStackEntry;
use Acidtumbleweed\Jetson\Assembly\Collection\ICollection;
use Acidtumbleweed\Jetson\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Jetson\Assembly\IAssemblyContext;
use Acidtumbleweed\Jetson\Assembly\Input\IInputDynamic;
use Acidtumbleweed\Jetson\Assembly\Input\InputFetcher;
use Acidtumbleweed\Jetson\Assembly\Stack\ProcessStacks;
use Acidtumbleweed\Jetson\Assembly\Variable\IVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\ArrayVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\IntVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StaticArrayVariable;
use Acidtumbleweed\Jetson\Assembly\Variable\Variables\StringVariable;
use Exception;

/**
 * Component Markup has access to the attributes authored in the markup for it through the ComponentAttributeInput.
 * For example, let's say your component 'Test' markup looked like this:
 * <p (class)>
 *  <children/>
 * </p>
 *
 * You would author it like so:
 * <Test class="title-text">
 *  <!-- This is where the children elements are, they can access the parent component's attributes. -->
 *  <p (class)>Component Contents</p>
 *  <p>Value: <(style)></p>
 * </Test>
 */
final class ComponentAttributeAllInput implements IInputDynamic
{
    private IntVariable $handle;

    /**
     * @param array|null $exclusions
     * @param bool $includeName
     */
    public function __construct(
        // TODO: We should be able to support inputs here
        private readonly array|null $exclusions,
        private readonly bool $includeName
    )
    {
        static $handleId = 0;
        $this->handle = new IntVariable($handleId++);
    }

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        $attribute = new ComponentAttributeAllInput(
            $arr['exclusions'],
            $arr['includeName']
        );

        $attribute->handle = $arr['handle'];

        return $attribute;
    }

    /**
     * @inheritDoc
     */
    public function GetHandle(): IVariable
    {
        return $this->handle;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    public function GetValue(IAssemblyContext $asm): IVariable|false
    {
        $collectionEntry = $asm->Stack()->Peek(ProcessStacks::ComponentAttributes->value);

        if ($collectionEntry === false)
            return false;

        $attributes = $collectionEntry->value;

        if ($attributes instanceof IComponentAttributes)
        {
            $compiled = '';
            $first = false;
            $keys = $attributes->AttributeKeys();

            foreach ($keys as $attributeKey)
            {
                // If the attribute has been excluded, then we should not append it to the text
                if ($this->exclusions != null && in_array($attributeKey, $this->exclusions))
                    continue;

                $potential = InputFetcher::Fetch($asm, $attributes->GetAttribute($attributeKey));

                if ($potential === false)
                    return false;

                if ($first)
                    $compiled .= ' ';
                else
                    $first = true;

                if ($this->includeName)
                {
                    $compiled .= $attributeKey;
                    $compiled .= '="';
                    $compiled .= $potential->Compile($asm);
                    $compiled .= '"';
                }
                else
                {
                    $compiled .= $potential->Compile($asm);
                }
            }

            return new StringVariable($compiled);
        }

        return false;
    }
}