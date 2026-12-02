<?php

/*
 * Front controller for the phpxe + Bulma example. Production needs vendor/ (phpxe-assembly only), build/ and public/;
 * the Bulma plugin's runtime classes are bundled into build/ by `composer build`.
 */

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;

if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)))
    return false;

if (!is_file(__DIR__ . '/../build/index.php'))
{
    http_response_code(503);
    exit('Not built yet. Run "composer install && composer build" in examples/bulma.');
}
require __DIR__ . '/../vendor/autoload.php';

// Works at the web root or in a subdirectory, with or without URL rewriting (see examples/blog for details).
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$route = '/' . trim(substr($requestPath, strlen(str_starts_with($requestPath, "$scriptDir/index.php") ? "$scriptDir/index.php" : $scriptDir)), '/');
$base = getenv('PHPXE_REWRITE') || getenv('REDIRECT_PHPXE_REWRITE') ? $scriptDir : "$scriptDir/index.php";

$link = fn(string $text, string $url) => ['text' => $text, 'url' => $url];

[$page, $variables] = match ($route)
{
    '/' => ['index', [
        'features' => [
            ['title' => 'Components', 'text' => 'Every Bulma element is a tag: <bulma-card>, <bulma-navbar>, <bulma-pagination> and 29 more.', 'tags' => ['32 components', 'slots'], 'actions' => [$link('Gallery', "$base/components")]],
            ['title' => 'Modifiers', 'text' => 'color="primary", size="large", rounded, outlined... become Bulma classes, and every other attribute passes through.', 'tags' => ['{...rest}', 'runtime class'], 'actions' => [$link('Buttons', "$base/components#buttons")]],
            ['title' => 'Zero deploy cost', 'text' => 'The plugin is a dev dependency. The build bundles its two small runtime classes and publishes its CSS.', 'tags' => ['require-dev', 'build/'], 'actions' => [$link('Dashboard', "$base/dashboard")]],
        ],
    ]],
    '/components' => ['components', [
        'count' => 32,
        'cardActions' => [$link('Save', '#cards'), $link('Edit', '#cards'), $link('Delete', '#cards')],
        'plans' => [['value' => 'free', 'text' => 'Free'], ['value' => 'pro', 'text' => 'Pro'], ['value' => 'team', 'text' => 'Team']],
        'levelItems' => [['heading' => 'Tweets', 'title' => '3,456'], ['heading' => 'Following', 'title' => '123'], ['heading' => 'Followers', 'title' => '456K']],
        'menuSections' => [
            ['label' => 'Elements', 'items' => [$link('Buttons', '#buttons'), $link('Tags', '#tags'), $link('Notifications', '#notifications'), $link('Progress', '#progress')]],
            ['label' => 'Components', 'items' => [$link('Card', '#cards'), $link('Forms', '#forms'), $link('Level', '#level'), $link('Pagination', '#pagination')]],
        ],
    ]],
    '/dashboard' => (function () use ($base, $link) {
        $page = max(1, min(12, (int)($_GET['page'] ?? 1)));
        $rows = [];
        for ($i = 1; $i <= 5; ++$i)
        {
            $n = ($page - 1) * 5 + $i;
            $rows[] = ["#10$n", ['Ada', 'Grace', 'Linus', 'Margaret', 'Dennis'][$n % 5], '$' . number_format(19 + $n * 7.5, 2), ['Paid', 'Pending', 'Shipped'][$n % 3]];
        }
        return ['dashboard', [
            'crumbs' => [$link('Home', "$base/"), $link('Admin', "$base/dashboard"), $link('Orders', "$base/dashboard")],
            'stats' => [
                ['label' => 'Revenue', 'value' => '$48,210', 'change' => 12],
                ['label' => 'Orders', 'value' => '1,204', 'change' => 4],
                ['label' => 'Refunds', 'value' => '18', 'change' => -3],
                ['label' => 'Visitors', 'value' => '89,400', 'change' => 21],
            ],
            'alerts' => 3,
            'tabs' => [$link('Orders', "$base/dashboard"), $link('Customers', "$base/dashboard?tab=customers"), $link('Reports', "$base/dashboard?tab=reports")],
            'tab' => "$base/dashboard" . (isset($_GET['tab']) ? '?tab=' . $_GET['tab'] : ''),
            'head' => ['Order', 'Customer', 'Total', 'Status'],
            'rows' => $rows,
            'page' => $page,
            'pages' => 12,
            'pageUrl' => "$base/dashboard?page=%d",
            'goals' => [
                ['name' => 'Monthly revenue', 'value' => 72, 'color' => 'primary'],
                ['name' => 'New customers', 'value' => 45, 'color' => 'info'],
                ['name' => 'Support tickets closed', 'value' => 93, 'color' => 'success'],
            ],
        ]];
    })(),
    default => [null, []],
};

if ($page === null)
{
    http_response_code(404);
    exit('Not found');
}

$ctx = (new AssemblyLoader(__DIR__ . '/../build'))->Context($page)
    ->Set('base', $base)
    ->Set('assets', $scriptDir)
    ->Set('path', $route === '/' ? "$base/" : "$base$route")
    ->Set('menu', [$link('Home', "$base/"), $link('Components', "$base/components"), $link('Dashboard', "$base/dashboard")]);
foreach ($variables as $name => $value)
    $ctx->Set($name, $value);

echo $ctx->Render();
