# phpxe

**phpxe** (PHP Executable) compiles HTML templates with components into *assemblies*: flat, precompiled instruction
lists that a tiny runtime executes in order. All the guesswork (what is markup, what is dynamic, which component is
which) happens once at build time, so a request just runs straight through the instructions.

phpxe is the successor to [Jetson](https://github.com/acidtumbleweed/Jetson). The full history is preserved here; see
[docs/ANALYSIS.md](docs/ANALYSIS.md) for a review of Jetson and what changed.

## Packages

phpxe is three Composer libraries, developed together in this repository:

| Package | Path | Depends on | Deploy it? |
|---|---|---|---|
| `acidtumbleweed/phpxe-assembly` | [packages/assembly](packages/assembly) | nothing | **Yes**: the runtime |
| `acidtumbleweed/phpxe-parser` | [packages/parser](packages/parser) | nothing | No |
| `acidtumbleweed/phpxe-compiler` | [packages/compiler](packages/compiler) | assembly, parser | No (unless you want on-server compiling) |

A site requires `phpxe-assembly` and has `phpxe-compiler` in `require-dev`. You build locally and deploy with
`composer install --no-dev`, so production can execute assemblies but cannot compile them.
[examples/site](examples/site) shows the whole workflow.

```
 your .html ──► Parser ──► nodes ──► Compiler ──► Assembly ──► export (build/*.php|*.pxe)
                                                                     │
                     production (phpxe-assembly only): AssemblyLoader ──► Context ──► HTML
```

## Markup

phpxe markup is HTML plus `{variables}` and a few reserved elements.

```html
<layout title="Home">                                  <!-- a component; attributes become its variables -->
  <slot name="head"><meta name="description" content="Latest posts"></slot>

  <h1>Welcome back, {user[name]}!</h1>                 <!-- {name} and [key] indexing, HTML-escaped -->
  <if cond="{cart[count]}" gt="0">
    <a href="/cart">Cart ({cart[count]})</a>
  <elseif cond="{user}" />
    <p>Your cart is empty.</p>
  <else />
    <a href="/login">Log in</a>
  </if>

  <foreach collection="{posts}" as="post" key="i">
    <post-card id="{post[id]}" title="{post[title]}">
      <is_first><strong>Newest!</strong></is_first>
    </post-card>
  <else />
    <p>No posts yet.</p>
  </foreach>
</layout>
```

### Variables

| Syntax | Meaning |
|---|---|
| `{name}` | A variable. Works in text, in attribute values (`href="/post/{post[id]}"`) and as `<{name}>`. |
| `{name[key]}`, `{name[0][key]}` | Index into arrays, `ArrayAccess` objects and object properties. |
| `{name?}` | Optional: renders nothing if undefined. Without `?`, an undefined variable or index is an error. |
| `<{tag} class="x">...</{tag}>` | A dynamically named element. |
| `<button (*)>`, `(* - label)`, `(type, value)` | In a component template: spread the component's attributes onto an element. |

Output is HTML-escaped unless the value is an `HtmlVariable` (trusted markup). Only `{}` is recognized in text, and
only when its contents look like a variable (`{ "a": 1 }` stays text). Comments, `<script>` and `<style>` are never
interpolated. Write `&#123;name}` for a literal `{name}`. `<?php` tags are rejected; logic belongs in component
classes or your back end.

### Elements

| Element | Meaning |
|---|---|
| `<if cond="{x}">…<elseif cond="{y}" />…<else />…</if>` | Conditional. `not` inverts; `eq`, `gt`, `gte`, `lt`, `lte="value"` compare (numbers numerically, otherwise as text). Undefined is false. |
| `<foreach collection="{posts}" as="post" key="i">…<else />…</foreach>` | Loop over an array or `Traversable`; the `<else />` part runs when it's empty. |
| `<is_first>`, `<is_last>`, `<is_at index="2">` | Inside a loop, each with optional `not`. |
| `<children />`, `<children slot="head" />` | In a component template: the content between the component's tags, or a named `<slot>`. |
| `<slot name="head">…</slot>` | Directly inside a component invocation: named content for `<children slot="head" />`. |

**Truthiness:** `false`, `0`, `0.0`, `''`, `null`, `[]` and empty `Countable`s are false. Note that `'0'` is true.

**Scoping is lexical.** A component template sees its own attributes, its own loop variables and the globals. It never
sees the caller's loop variables. Content passed in (children and slots) renders in the caller's scope.

## Components

A component is a template, optionally with a PHP class. It has two halves, so the compiler never ships:

```php
// Runtime half: ships with your site (depends on phpxe-assembly only).
class PostCard extends \Acidtumbleweed\Phpxe\Assembly\Component\Component
{
    public function Process(Context $ctx, IComponentAttributes $attributes): bool
    {
        $ctx->Set('summary', mb_strimwidth((string)$attributes->GetAttribute($ctx, 'body'), 0, 80, '…'));
        return true;   // false renders nothing
    }
}

// Compile-time half: extends the runtime class and adds what only the compiler needs.
final class PostCardCompiler extends PostCard implements \Acidtumbleweed\Phpxe\Compiler\Component\ICompilerComponent
{
    public static function Template(): string { return file_get_contents(__DIR__ . '/post-card.html'); }
}
```

You register `PostCardCompiler`; the assembly records only `PostCard`, the nearest ancestor that isn't a compiler
component. Inside a template, every attribute is a variable (`<post-card title="…">` → `{title}`), and anything
`Process()` sets with `$ctx->Set()` is too. Template-only components need no class: drop `components/<name>.html` into the component directory. A
runtime class can also point at its file with `#[Template('post-card.html')]`.

Components are **embedded** in each assembly that uses them (`"embed": true`) or exported once to `build/com/<name>`
and loaded on demand.

## Usage

```bash
# Compile every page under pages/ into build/ (php format = opcache-friendly)
vendor/bin/phpxe build pages build --config=phpxe.json --format=php
```

```php
use Acidtumbleweed\Phpxe\Assembly\AssemblyLoader;
use Acidtumbleweed\Phpxe\Assembly\Pipeline\Import\PhpImporter;

$loader = new AssemblyLoader(__DIR__ . '/build', new PhpImporter() /*, 'apcu-prefix:' */);

$loader->Context('index')
    ->Set('siteName', 'phpxe')            // string, int, float, bool, array, object or IVariable
    ->Set('user', $user)                  // index into it: {user[name]}
    ->Set('posts', $rows)                 // loop over it: <foreach collection="{posts}" as="post">
    ->Execute();                          // or ->Render() to get a string
```

An `Assembly` is immutable and holds no request state, so cache it any way you like. Each request gets its own
`Context`. Compiling in memory is one call: `(new Compiler($config))->Compile($html)->CreateContext()->Set(...)->Render()`.

### Configuration (`phpxe.json`)

```json
{
    "componentDirectory": "components",
    "embedComponents": false,
    "components": {
        "post-card": "App\\Components\\PostCardCompiler",
        "badge": { "template": "ui/badge.html", "embed": true }
    },
    "patterns": { "markdown": "App\\Patterns\\MarkdownPattern" },
    "inputs": { "<>": { "factory": "App\\Inputs\\TranslationFactory", "pattern": "/^[a-z.]+$/" } }
}
```

Custom **patterns** (reserved elements) implement `Compiler\Pattern\IPattern`; custom **inputs** register a delimiter
pair with an `IInputFactory`.

## Performance

Measured on the example site (PHP 8.3, single core, one run on a cloud VM, so read these as rough figures):

| | |
|---|---|
| Compile home page + 2 components | ~0.26 ms |
| Load assembly, `.php` + opcache | ~0.008 ms |
| Load assembly, `.pxe` (gzip + unserialize) | ~0.033 ms |
| Render home page with 20 component instances | ~0.14 ms |

Adjacent static markup and inline inputs compile into a single `HtmlInstruction`, so a static page is one `echo`.

## Development

```bash
composer install
composer test
```

## License

MIT
