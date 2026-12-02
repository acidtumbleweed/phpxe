# phpxe-assembly

The phpxe runtime: loads precompiled assemblies and executes them. It has no dependencies and is the only phpxe
package a production site needs.

```php
$loader = new AssemblyLoader(__DIR__ . '/build', new PhpImporter());
$loader->Context('index')->Set('Title', 'Hello')->AddCollection('posts', $rows)->Execute();
```

See the [phpxe README](../../README.md).
