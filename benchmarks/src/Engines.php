<?php

namespace Bench;

use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;
use Acidtumbleweed\Phpxe\Compiler\Compiler;
use Acidtumbleweed\Phpxe\Compiler\CompilerConfiguration;
use Acidtumbleweed\Phpxe\Compiler\Export\NativeExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\PhpExporter;
use Acidtumbleweed\Phpxe\Compiler\Export\SerializedExporter;

/**
 * One adapter per engine. Make() builds a renderer from scratch the way a fresh PHP-FPM request would: new engine
 * object, compiled templates loaded from that engine's cache. Prepare() fills the cache (compiles) ahead of time.
 */
final class Engines
{
    public const NAMES = ['phpxe-native', 'phpxe', 'php', 'twig', 'blade', 'latte', 'smarty'];

    public static function Templates(string $engine): string
    {
        return dirname(__DIR__) . "/templates/$engine";
    }

    public static function Cache(string $engine): string
    {
        return dirname(__DIR__) . "/var/cache/$engine";
    }

    /** Compiles (or warms) everything so Make() only ever reads the cache. */
    public static function Prepare(string $engine, ?string $cache = null): void
    {
        $cache ??= self::Cache($engine);
        @mkdir($cache, 0777, true);

        if ($engine === 'phpxe-native')
        {
            $config = CompilerConfiguration::FromArray(['componentDirectory' => self::Templates('phpxe') . '/components']);
            (new Compiler($config))->Build(self::Templates('phpxe') . '/pages', $cache, new NativeExporter());
            return;
        }

        if ($engine === 'phpxe')
        {
            $config = CompilerConfiguration::FromArray(['componentDirectory' => self::Templates('phpxe') . '/components']);
            (new Compiler($config))->Build(self::Templates('phpxe') . '/pages', $cache . '/php', new PhpExporter());
            (new Compiler($config))->Build(self::Templates('phpxe') . '/pages', $cache . '/pxe', new SerializedExporter());
            return;
        }

        foreach (['hello', 'blog', 'table'] as $scenario)
            self::Make($engine, $cache)($scenario, Data::For($scenario));
    }

    /**
     * @return callable(string $scenario, array $data): string
     */
    public static function Make(string $engine, ?string $cache = null): callable
    {
        $cache ??= self::Cache($engine);
        $templates = self::Templates($engine);

        switch ($engine)
        {
            case 'phpxe-native':
                $loader = new AssemblyLoader($cache, new PhpImporter());
                return function (string $scenario, array $data) use ($loader): string {
                    $ctx = $loader->Context($scenario);
                    foreach ($data as $name => $value)
                        $ctx->Set($name, $value);
                    return $ctx->Render();
                };

            case 'phpxe':
                $loader = new AssemblyLoader("$cache/php", new PhpImporter());
                return function (string $scenario, array $data) use ($loader): string {
                    $ctx = $loader->Context($scenario);
                    foreach ($data as $name => $value)
                        $ctx->Set($name, $value);
                    return $ctx->Render();
                };

            case 'php':
                require_once __DIR__ . '/plain.php';
                return fn(string $scenario, array $data): string => \Bench\Plain\capture("$templates/$scenario.php", $data);

            case 'twig':
                $twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader($templates), ['cache' => $cache, 'auto_reload' => false]);
                return fn(string $scenario, array $data): string => $twig->render("$scenario.twig", $data);

            case 'blade':
                $files = new \Illuminate\Filesystem\Filesystem();
                $resolver = new \Illuminate\View\Engines\EngineResolver();
                $blade = new \Illuminate\View\Compilers\BladeCompiler($files, $cache);
                $resolver->register('blade', fn() => new \Illuminate\View\Engines\CompilerEngine($blade, $files));
                $factory = new \Illuminate\View\Factory($resolver, new \Illuminate\View\FileViewFinder($files, [$templates]), new \Illuminate\Events\Dispatcher(new \Illuminate\Container\Container()));
                return fn(string $scenario, array $data): string => $factory->make($scenario, $data)->render();

            case 'latte':
                $latte = new \Latte\Engine();
                $latte->setTempDirectory($cache);
                $latte->setLoader(new \Latte\Loaders\FileLoader($templates));
                $latte->setAutoRefresh(false);
                return fn(string $scenario, array $data): string => $latte->renderToString("$scenario.latte", $data);

            case 'smarty':
                $smarty = new \Smarty\Smarty();
                $smarty->setTemplateDir($templates)->setCompileDir($cache)->setEscapeHtml(true);
                $smarty->setCompileCheck(\Smarty\Smarty::COMPILECHECK_OFF);
                return function (string $scenario, array $data) use ($smarty): string {
                    $template = $smarty->createTemplate("$scenario.tpl");
                    $template->assign($data);
                    return $template->fetch();
                };
        }

        throw new \InvalidArgumentException("Unknown engine '$engine'.");
    }

    /** Whitespace-insensitive form of the output, used to check every engine renders the same page. */
    public static function Normalize(string $html): string
    {
        return trim(preg_replace(['/>\s+</', '/\s+/'], ['><', ' '], $html));
    }
}
