<?php

namespace Acidtumbleweed\PhpxeBulma;

use Acidtumbleweed\Phpxe\Assembly\Component\IComponentAttributes;
use Acidtumbleweed\Phpxe\Assembly\Context;

/**
 * <bulma-pagination current="{page}" total="{pages}" url="/posts?page=%d" />
 * Uses the "bulma.pages" service to pick which links to show.
 */
final class Pagination extends Modifiers
{
    public static function ConsumedAttributes(): array
    {
        return [...parent::ConsumedAttributes(), 'current', 'total', 'url', 'around'];
    }

    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        parent::Process($ctx, $attributes);

        $current = (int)(string)$attributes->GetAttribute($ctx, 'current');
        $total = (int)(string)$attributes->GetAttribute($ctx, 'total');
        $url = (string)($attributes->GetAttribute($ctx, 'url') ?? '?page=%d');
        $around = (int)(string)($attributes->GetAttribute($ctx, 'around') ?? 1);
        if ($total < 2)
            return false;

        $link = fn(int $page) => sprintf($url, $page);
        $pages = array_map(fn(?int $page) => $page === null
            ? ['ellipsis' => true]
            : ['ellipsis' => false, 'number' => $page, 'url' => $link($page), 'current' => $page === $current],
            $ctx->Service('bulma.pages')->Pages($current, $total, $around));

        $ctx->Set('pages', $pages)
            ->Set('prev', $current > 1 ? $link($current - 1) : null)
            ->Set('next', $current < $total ? $link($current + 1) : null);
        return true;
    }
}
