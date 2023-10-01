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
final class ComponentAttributeInput implements IInputDynamic
{
    /**
     * @param StaticArrayVariable $handle
     * @param bool $includeName
     */
    public function __construct(
        // TODO: We should be able to support inputs here
        private readonly StaticArrayVariable $handle,
        private readonly bool $includeName = true
    ) {}

    /**
     * Static constructor for serialization.
     * @param array $arr
     * @return object
     */
    public static function __set_state(array $arr): object
    {
        return new ComponentAttributeInput($arr['handle'], $arr['includeName']);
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
        if (!$this->handle->HasValue())
            return false;

        $collectionEntry = $asm->Stack()->Peek(ProcessStacks::ComponentAttributes->value);

        if ($collectionEntry === false)
            return false;

        $compiled = '';

        $attributes = $collectionEntry->value;

        if ($attributes instanceof IComponentAttributes)
        {
            $lastI = $this->handle->Count()-1;

            for ($i=0; $i<$this->handle->Count(); ++$i)
            {
                $e = $this->handle->ElementAt($i);

                if ($e instanceof StringVariable)
                {
                    $attributeName = $e->GetValue();

                    if ($attributes->HasAttribute($attributeName))
                    {
                        if (($potential = InputFetcher::Fetch($asm, $attributes->GetAttribute($attributeName))) === false)
                            return false;

                        if ($this->includeName)
                        {
                            $compiled .= $attributeName;
                            $compiled .= '="';
                            $compiled .= $potential->Compile($asm);
                            $compiled .= '"';
                        }
                        else
                        {
                            $compiled .= $potential->Compile($asm);
                        }

                        if ($i < $lastI)
                            $compiled .= ' ';
                    }
                }
            }

            return new StringVariable($compiled);
        }

        return false;
    }
}