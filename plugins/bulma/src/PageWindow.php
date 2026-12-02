<?php

namespace Acidtumbleweed\PhpxeBulma;

/**
 * Service "bulma.pages": which page links to show around the current page, with ellipses for gaps.
 * Plugins expose services like this one so components (theirs or yours) can share logic: $ctx->Service('bulma.pages').
 */
final class PageWindow
{
    /**
     * @return array<int, int|null> Page numbers in order; null marks an ellipsis.
     */
    public function Pages(int $current, int $total, int $around = 1): array
    {
        $pages = [];
        $last = 0;
        for ($page = 1; $page <= $total; ++$page)
        {
            if ($page !== 1 && $page !== $total && abs($page - $current) > $around)
                continue;
            if ($page - $last > 1)
                $pages[] = null;
            $pages[] = $last = $page;
        }
        return $pages;
    }
}
