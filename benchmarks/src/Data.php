<?php

namespace Bench;

/**
 * Deterministic data for every scenario, identical for every engine. Titles include & and < so escaping is exercised.
 */
final class Data
{
    public static function For(string $scenario): array
    {
        return match ($scenario)
        {
            'hello' => [
                'title' => 'Hello',
                'user' => ['name' => 'Ann & Bo', 'messages' => 3],
                'current' => '/blog',
                'menu' => self::Menu(),
            ],
            'blog' => [
                'title' => 'Latest posts',
                'siteName' => 'Bench <Blog>',
                'year' => 2026,
                'current' => '/',
                'menu' => self::Menu(),
                'posts' => $posts = self::Posts(20),
                'recent' => array_slice($posts, 0, 5),
            ],
            'table' => [
                'rows' => array_map(fn($r) => array_map(fn($c) => $c % 2 ? "r{$r}c{$c} & more" : $r * 10 + $c, range(0, 9)), range(1, 1000)),
            ],
        };
    }

    private static function Menu(): array
    {
        return array_map(fn($p) => ['url' => $p[0], 'label' => $p[1]], [['/', 'Home'], ['/blog', 'Blog'], ['/archive', 'Archive'], ['/about', 'About'], ['/contact', 'Contact']]);
    }

    private static function Posts(int $count): array
    {
        $posts = [];
        for ($i = 1; $i <= $count; ++$i)
        {
            $posts[] = [
                'slug' => "post-$i",
                'title' => "Post number $i: tips & <tricks>",
                'author' => $i % 2 ? 'Ann' : 'Bo',
                'date' => sprintf('2026-11-%02d', 30 - $i),
                'featured' => $i % 5 === 1,
                'excerpt' => str_repeat("Sentence $i about templates & speed. ", 4),
                'tags' => ['php', "tag$i", 'html'],
            ];
        }
        return $posts;
    }
}
