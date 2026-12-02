<?php

namespace App\Components;

use Acidtumbleweed\Phpxe\Assembly\Component\Component;
use Acidtumbleweed\Phpxe\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * Runtime half of <post-meta post="{post}" />: formats the date and estimates reading time.
 * This class ships to production.
 */
class PostMeta extends Component
{
    private const WORDS_PER_MINUTE = 200;

    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        $post = $attributes->GetAttribute($ctx, 'post')?->GetValue();
        if (!is_array($post))
            return false;

        $ctx->Set('date', date('M j, Y', strtotime($post['date'])));
        $ctx->Set('minutes', max(1, (int)ceil($post['words'] / self::WORDS_PER_MINUTE)));
        return true;
    }
}
