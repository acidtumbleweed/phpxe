<?php

namespace App;

use Acidtumbleweed\Phpxe\Assembly\Variable\Variables\HtmlVariable;

/**
 * Data access for the demo blog. Pages receive plain arrays; phpxe templates index into them with {post[title]}.
 */
final class Blog
{
    public const PAGE_SIZE = 3;

    private array $posts;
    private array $authors;

    public function __construct(string $contentDir)
    {
        $this->authors = require $contentDir . '/authors.php';
        $this->posts = array_map(fn(array $post) => $this->Prepare($post), require $contentDir . '/posts.php');
        usort($this->posts, fn($a, $b) => strcmp($b['date'], $a['date']));
    }

    public function All(): array { return $this->posts; }

    public function Find(string $slug): ?array
    {
        foreach ($this->posts as $post)
            if ($post['slug'] === $slug)
                return $post;
        return null;
    }

    public function Author(string $slug): ?array { return $this->authors[$slug] ?? null; }

    public function ByAuthor(string $slug): array
    {
        return array_values(array_filter($this->posts, fn($p) => $p['author']['slug'] === $slug));
    }

    public function ByTag(string $tag): array
    {
        return array_values(array_filter($this->posts, fn($p) => in_array($tag, $p['tags'], true)));
    }

    public function Search(string $query): array
    {
        $query = strtolower(trim($query));
        if ($query === '')
            return [];
        return array_values(array_filter($this->posts, fn($p) =>
            str_contains(strtolower($p['title'] . ' ' . $p['excerpt'] . ' ' . strip_tags((string)$p['body'])), $query)));
    }

    /** Tag => number of posts, most used first. */
    public function Tags(): array
    {
        $counts = [];
        foreach ($this->posts as $post)
            foreach ($post['tags'] as $tag)
                $counts[$tag] = ($counts[$tag] ?? 0) + 1;
        arsort($counts);
        return array_map(fn($tag, $count) => ['name' => $tag, 'count' => $count], array_keys($counts), $counts);
    }

    /** [['year' => 2026, 'posts' => [...]], ...] newest first. */
    public function Archive(): array
    {
        $years = [];
        foreach ($this->posts as $post)
            $years[substr($post['date'], 0, 4)][] = $post;
        return array_map(fn($year, $posts) => ['year' => $year, 'count' => count($posts), 'posts' => $posts], array_keys($years), $years);
    }

    /**
     * One page of $posts plus what the <pagination> component needs.
     */
    public function Paginate(array $posts, int $page, string $url): array
    {
        $pages = max(1, (int)ceil(count($posts) / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);
        $link = fn(int $n) => $n === 1 ? $url : $url . (str_contains($url, '?') ? '&' : '?') . 'page=' . $n;

        return [
            'posts' => array_slice($posts, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE),
            'pagination' => [
                'current' => $page,
                'total' => $pages,
                'prev' => $page > 1 ? $link($page - 1) : null,
                'next' => $page < $pages ? $link($page + 1) : null,
                'pages' => array_map(fn($n) => ['number' => $n, 'url' => $link($n), 'current' => $n === $page], range(1, $pages)),
            ],
        ];
    }

    private function Prepare(array $post): array
    {
        $post['author'] = $this->authors[$post['author']];
        $post['words'] = str_word_count(strip_tags($post['body']));
        $post['commentCount'] = count($post['comments']);
        $post['body'] = new HtmlVariable($post['body']);
        return $post;
    }
}
