<?php

namespace Acidtumbleweed\Phpxe\Tests\Fixtures;

use Acidtumbleweed\Phpxe\Assembly\Component\Component;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * Runtime half: the only part a deployed site needs.
 */
class Greeting extends Component
{
    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        if ($attributes->HasAttribute('hidden'))
            return false;

        $name = (string)($attributes->GetAttribute($ctx, 'name') ?? 'stranger');
        $ctx->Set('Message', 'Hello, ' . $name . '!');
        return true;
    }
}
