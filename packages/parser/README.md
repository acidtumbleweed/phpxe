# phpxe-parser

Parses phpxe markup (HTML plus inputs such as `{name}`, `{post[title]}` and `{...rest}`) into a flat stream of plain data
nodes (`TextNode`, `ElementNode`) with source positions. It has no dependencies and doesn't know about instructions or
components, so it can be reused by other tools (linters, editors, formatters).

```php
foreach ((new Parser())->Parse($html, 'page.html') as $node) { ... }
```

See the [phpxe README](../../README.md).
