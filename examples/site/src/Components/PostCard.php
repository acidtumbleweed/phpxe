<?php

namespace App\Components;

use Acidtumbleweed\Phpxe\Assembly\Component\Component;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * Runtime half of <post-card>. Deployed with the site.
 */
class PostCard extends Component
{
    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        $body = (string)$attributes->GetAttribute($ctx, 'body');
        $ctx->Set('summary', mb_strimwidth($body, 0, 80, '…'));
        return true;
    }
}
