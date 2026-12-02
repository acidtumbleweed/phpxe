<?php

namespace Acidtumbleweed\Phpxe\Compiler\Plugin;

/**
 * Finds installed phpxe plugins: Composer packages of type "phpxe-plugin". A plugin's config lives in phpxe.json at its
 * root, or wherever its composer.json "extra": { "phpxe": "path/to/phpxe.json" } says.
 */
final class PluginDiscovery
{
    /**
     * @return array<string, string> Package name => directory containing its phpxe.json.
     */
    public static function Find(string $vendorDirectory): array
    {
        $installed = rtrim($vendorDirectory, '/\\') . '/composer/installed.json';
        if (!is_file($installed))
            return [];

        $data = json_decode((string)file_get_contents($installed), true);
        $packages = $data['packages'] ?? $data ?? [];

        $plugins = [];
        foreach ($packages as $package)
        {
            if (($package['type'] ?? '') !== 'phpxe-plugin')
                continue;

            $directory = realpath(dirname($installed) . '/' . ($package['install-path'] ?? '../' . $package['name']));
            if ($directory === false)
                continue;

            $config = $package['extra']['phpxe'] ?? 'phpxe.json';
            $plugins[$package['name']] = dirname($directory . '/' . $config);
        }

        ksort($plugins);
        return $plugins;
    }
}
