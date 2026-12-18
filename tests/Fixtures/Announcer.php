<?php

namespace Acidtumbleweed\Phpxe\Tests\Fixtures;

use Acidtumbleweed\Phpxe\Assembly\Component\Component;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Phpxe\Assembly\Context;
use Acidtumbleweed\Phpxe\Compiler\Component\Template;

/**
 * Sets a GLOBAL variable while rendering ({notice} = its text attribute), for the test that components rendered
 * after it see the change in both execution modes.
 */
#[Template('components/announcer.html')]
final class Announcer extends Component
{
    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        $ctx->Globals()->Set('notice', (string)$attributes->GetAttribute($ctx, 'text'));
        return true;
    }
}
