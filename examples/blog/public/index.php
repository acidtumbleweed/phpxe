<?php

/*
 * Front controller for the phpxe example blog.
 *
 * It only routes, loads data and sets variables; all markup lives in pages/ and components/, compiled into build/.
 * Works at the web root or in a subdirectory (e.g. /phpxe/examples/blog/public/), with or without URL rewriting:
 *   with mod_rewrite (see .htaccess)  ->  /phpxe/examples/blog/public/post/introducing-phpxe
 *   without                            ->  /phpxe/examples/blog/public/index.php/post/introducing-phpxe
 */

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Exception\AssemblyException;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;
use App\Blog;

$started = hrtime(true);

// The PHP development server serves files like assets/site.css directly.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)))
    return false;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file(__DIR__ . '/../build/index.php') || !is_file($autoload))
{
    http_response_code(503);
    exit('The blog has not been built yet. Run "composer install && composer build" in examples/blog.');
}
require $autoload;

// region URLs

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$pretty = getenv('PHPXE_REWRITE') || getenv('REDIRECT_PHPXE_REWRITE');   // set by .htaccess or composer serve

if (str_starts_with($requestPath, "$scriptDir/index.php"))
    $route = substr($requestPath, strlen("$scriptDir/index.php"));
else
    $route = substr($requestPath, strlen($scriptDir));
$route = '/' . trim((string)$route, '/');

$base = $pretty ? $scriptDir : "$scriptDir/index.php";   // prefix for page links
$assets = "$scriptDir/assets";                             // static files are always served directly

// endregion

$blog = new Blog(__DIR__ . '/../content');
$loader = new AssemblyLoader(__DIR__ . '/../build', new PhpImporter());
$pageNumber = max(1, (int)($_GET['page'] ?? 1));

// region Routing: [page assembly, page variables, active nav section]

$segments = explode('/', trim($route, '/'));
[$page, $variables, $section] = match (true)
{
    $route === '/' => ['index', $blog->Paginate($blog->All(), $pageNumber, "$base/"), 'home'],

    $segments[0] === 'post' && isset($segments[1]) && ($post = $blog->Find($segments[1])) !== null => [
        'post',
        [
            'post' => $post,
            'related' => array_slice(array_values(array_filter($blog->ByTag($post['tags'][0]), fn($p) => $p['slug'] !== $post['slug'])), 0, 3),
        ],
        'home',
    ],

    $segments[0] === 'tag' && isset($segments[1]) => [
        'tag',
        ['tag' => $segments[1]] + $blog->Paginate($blog->ByTag($segments[1]), $pageNumber, "$base/tag/" . rawurlencode($segments[1])),
        'home',
    ],

    $segments[0] === 'author' && isset($segments[1]) && ($author = $blog->Author($segments[1])) !== null => [
        'author', ['author' => $author, 'posts' => $blog->ByAuthor($segments[1])], 'about',
    ],

    $route === '/archive' => ['archive', ['years' => $blog->Archive()], 'archive'],

    $route === '/search' => (function () use ($blog) {
        $results = $blog->Search($_GET['q'] ?? '');
        return ['search', ['results' => $results, 'count' => count($results)], 'search'];
    })(),

    $route === '/about' => ['about', ['authors' => array_map(fn($slug) => $blog->Author($slug), ['ada', 'mira'])], 'about'],

    default => ['404', ['path' => $route], ''],
};

// endregion

if ($page === '404')
    http_response_code(404);

try
{
    $ctx = $loader->Context($page);

    // Globals: available to every page and every component.
    $ctx->Set('siteName', 'phpxe Blog')
        ->Set('base', $base)
        ->Set('assets', $assets)
        ->Set('section', $section)
        ->Set('year', (int)date('Y'))
        ->Set('query', trim($_GET['q'] ?? ''))
        ->Set('menu', [
            ['label' => 'Home', 'path' => '/', 'section' => 'home'],
            ['label' => 'Archive', 'path' => '/archive', 'section' => 'archive'],
            ['label' => 'Search', 'path' => '/search', 'section' => 'search'],
            ['label' => 'About', 'path' => '/about', 'section' => 'about'],
        ])
        ->Set('recent', array_slice($blog->All(), 0, 4))
        ->Set('allTags', $blog->Tags());

    foreach ($variables as $name => $value)
        $ctx->Set($name, $value);

    echo $ctx->Render();
    printf("\n<!-- phpxe: rendered assembly '%s' in %.2f ms -->\n", $page, (hrtime(true) - $started) / 1e6);
}
catch (AssemblyException $e)
{
    http_response_code(500);
    error_log('phpxe: ' . $e->getMessage());
    echo '<h1>Something went wrong</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>';
}
