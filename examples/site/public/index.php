<?php

/*
 * Production front controller. Needs only vendor/ (with phpxe-assembly), src/ (runtime component classes) and build/.
 */

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;

require __DIR__ . '/../vendor/autoload.php';

$posts = [
    ['id' => 2, 'title' => 'Compiling HTML', 'tags' => ['phpxe', 'performance'], 'body' => 'phpxe does the guesswork at build time so requests just run instructions in order.'],
    ['id' => 1, 'title' => 'Hello <world>', 'tags' => [], 'body' => 'Variables are escaped automatically, so this title is safe.'],
];

// "php" format + opcache: assemblies load from shared memory. Pass an APCu prefix as a third argument to also cache.
$loader = new AssemblyLoader(__DIR__ . '/../build', new PhpImporter());

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/blog/post')
{
    $post = array_column($posts, null, 'id')[(int)($_GET['id'] ?? 0)] ?? null;
    if ($post === null)
    {
        http_response_code(404);
        exit('Not found');
    }
    $ctx = $loader->Context('blog/post')->Set('post', $post);
}
else
{
    $ctx = $loader->Context('index')->Set('posts', $posts);
}

$ctx->Set('siteName', 'phpxe example')
    ->Set('path', $path)
    ->Set('menu', [['url' => '/', 'text' => 'Home'], ['url' => '/blog/post', 'text' => 'Latest post']])
    ->Execute();
