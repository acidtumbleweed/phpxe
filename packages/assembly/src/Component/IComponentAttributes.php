<?php

namespace Acidtumbleweed\Phpxe\Assembly\Component;

use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Assembly\Variable\IVariable;

/**
 * Read access to the attributes authored on a component invocation, e.g. <card title="Hi" featured>.
 */
interface IComponentAttributes
{
    /** @return string[] */
    function AttributeNames(): array;

    function HasAttribute(string $name): bool;

    /** Resolves an attribute's value for this request, or null if it was not authored. */
    function GetAttribute(Context $ctx, string $name): ?IVariable;
}
