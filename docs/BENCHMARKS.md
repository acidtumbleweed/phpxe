# phpxe benchmarks

How fast is phpxe compared to the PHP template engines people already use, and where should compiled assemblies be
stored? Everything here is reproducible with the suite in [`benchmarks/`](../benchmarks); raw results are in
[`benchmarks/results/`](../benchmarks/results).

**Summary**

- With the native format (now the default), phpxe is the fastest template engine tested: **1.7–2.3× faster per
  request than Twig, Latte, Blade and Smarty** on a realistic page (2–7× on a big table), and within reach of
  hand-written PHP.
- Over HTTP (nginx + PHP-FPM) that becomes **~25–30% more requests per second than Twig or Latte** on a page with a
  layout, a loop and 20 component instances, and 55–60% more than Blade or Smarty.
- **Keep assemblies on disk and let opcache cache them.** Memcached and Redis are the *slowest* places to keep them:
  every load is a network round trip plus an unserialize, 30–40× slower than opcache. A shared cache only makes sense
  for data that changes at runtime, not for compiled code.

Last run: 2026-12-18 (first run 2026-12-02; the numbers moved within the machine's normal spread, the ratios held).

## Setup

| | |
|---|---|
| Machine | Cloud VM, 4 vCPU (Intel Xeon @ 2.30 GHz), 15 GB RAM. Shared hardware: repeated runs vary by roughly ±20–30%, so compare ratios, not absolute numbers. |
| PHP | 8.3.6, opcache on, JIT off (run on 2026-12-18) |
| Engines | Twig 3.31.1, Blade (illuminate/view 11.51.0), Latte 3.1.10, Smarty 5.9.1, plain PHP templates |
| phpxe | `phpxe-native`: the new generated-code format. `phpxe`: the previous interpreted format (`--format=php`). |

### The pages

Each engine renders the same three pages, and the harness checks that every engine produces the same HTML
(whitespace aside) before timing anything.

| Page | What it exercises |
|---|---|
| **hello** | A heading, two variables and a 5-link nav with an "active" class. The smallest realistic page. |
| **blog** | Layout (inheritance/slots), active nav, sidebar of 5 recent posts, and 20 post cards. Each card is a component/include with a conditional class, a conditional badge and a nested tag loop. All output escaped. 8.6 KB of HTML. |
| **table** | 1,000 rows × 10 cells, every cell escaped. 203 KB of HTML. Raw loop and escaping speed. |

Each engine uses its idiomatic reuse mechanism: Twig `extends`/`include`, Blade `@extends`/`@include`, Latte
`{layout}`/`{include}`, Smarty `{extends}`/`{include}`, phpxe components, and plain PHP `include` with
`htmlspecialchars`.

## Results

### Per request (CLI, µs, lower is better)

Each measurement builds a fresh engine and loads its compiled templates from opcache, as a PHP-FPM request would, then
renders. Median of 7 batches of 1,000 requests (50 for the table).

| | **phpxe native** | phpxe interpreted | plain PHP | Twig | Blade | Latte | Smarty |
|---|---|---|---|---|---|---|---|
| hello | **8.8** | 25.6 | 2.2 | 17.7 | 16.7 | 39.6 | 20.6 |
| blog | **87** | 274 | 41 | 148 | 203 | 166 | 157 |
| table | **867** | 6,248 | 1,183 | 2,413 | 5,854 | 1,530 | 2,621 |

"Warm" renders (one engine instance, template already loaded) tell the same story: native phpxe is 6.3 / 78 / 858 µs
against Twig's 7.4 / 123 / 2,361 µs. Compiling the whole blog page from scratch is also the fastest (1.8 ms; Latte 2.9,
Twig 3.7, Smarty 6.9, Blade 8.8 ms).

### Over HTTP (requests per second, higher is better)

nginx + PHP-FPM (4 workers, opcache on, `validate_timestamps=0`), `wrk -t2 -c8 -d10s`. This includes everything a
real request costs: FastCGI, Composer's autoloader, and building the page data.

| | **phpxe native** | phpxe interpreted | plain PHP | Twig | Blade | Latte | Smarty |
|---|---|---|---|---|---|---|---|
| hello | **22,911** | 18,435 | 29,621 | 20,557 | 18,630 | 18,092 | 18,242 |
| blog | **11,125** | 6,345 | 16,840 | 8,799 | 7,169 | 8,558 | 8,664 |
| table | **1,581** | 494 | 1,468 | 981 | 537 | 1,298 | 958 |

Median latency on the blog page: phpxe native 0.69 ms, Twig 0.87 ms, Latte 0.90 ms.

## Where to store assemblies (the memcache question)

Same blog page, loaded per request from each store. The "load" column is just fetching the page and its two
components; the HTTP column is full requests per second.

| Store | Load (µs) | HTTP req/s |
|---|---|---|
| **Native files + opcache** (default) | **4.8** | **10,840** |
| `.php` export + opcache (interpreted) | 19 | 6,252 |
| APCu (interpreted, serialized in shared memory) | 37 | 5,784 |
| Disk, `.pxe` (gzip + unserialize) | 99 | 4,833 |
| Memcached | 166 | 4,180 |
| Memcached + igbinary | 152 | 4,167 |
| Redis | 205 | 4,274 |
| Redis + igbinary | 194 | 4,244 |

The `.pxe` load includes the class check that `unserialize` now runs under (only assembly classes may appear in the
file): about a fifth of its load time, and nothing to the default native format, which never unserializes.

Memcached and Redis lose for structural reasons, not because they're slow servers. Every request pays a network round
trip per assembly (the page plus each component), then rebuilds the whole object graph with `unserialize()`. Opcache
instead keeps native assemblies as compiled PHP in shared memory, and loading one only creates a closure. A
natively compiled assembly *can't* even be put in memcached (it contains a closure), and it doesn't need to be.

**For the CMS:** keep compiled pages as files in a build directory on each server, which you can rsync from a build
step or regenerate when content changes. Use memcached or Redis for what genuinely varies at runtime, such as query
results, sessions and fragments built from user data, not for the templates themselves.

## Why the native format is fast

phpxe used to compile templates into an object graph that its runtime walked instruction by instruction, creating an
object for every value and looking each variable up through a scope stack. The native exporter compiles the same
assembly into PHP code:

```html
<foreach collection="{posts}" as="post"><h2>{post[title]}</h2></foreach>
```

```php
$items1 = R::Iter(($v['posts'] ?? R::Var($v, 'posts', true)));
if ($items1 !== []) {
    $n1 = \count($items1);
    $i1 = 0;
    foreach ($items1 as $k1 => $l1_post_42b9) {
        echo '<h2>', (\is_string($o0 = ((\is_array($t1 = $l1_post_42b9) && isset($t1['title'])) ? $t1['title'] : R::Idx($t1, 'title', 'post[title]', true))) ? \htmlspecialchars($o0, 59, 'UTF-8') : (\is_int($o0) ? $o0 : R::E($o0))), '</h2>';
        ++$i1;
    }
}
```

- Loop variables are PHP locals, resolved at compile time.
- Indexing takes an `isset` fast path on arrays.
- Escaping is inlined.
- A component's children and slots become closures that capture the caller's variables. That keeps phpxe's lexical
  scoping without any runtime scope tracking.

It beats the other engines mainly because they still do some of this work at runtime: Twig's attribute access helper,
Blade's view factory and event system, Latte's and Smarty's template objects.

The whole test suite runs against both execution modes (`PHPXE_NATIVE=1 composer test`), so they're checked to behave
identically: escaping, scoping, slots, errors and so on.

## Caveats

- One machine, shared cloud hardware. Run the suite on your own server for numbers that matter to you.
- Benchmarks measure template rendering. In a full application, routing, database queries and framework bootstrap
  usually dominate. A faster template layer matters most on high-traffic, cache-friendly pages.
- Each engine is used the straightforward way; none is tuned beyond turning off its template-freshness checks.
- Plain PHP is the floor. It does no auto-escaping by itself (escaping here uses an `e()` helper), and it has no
  components or inheritance.

## Reproducing

```bash
cd benchmarks
composer install
php -d opcache.enable_cli=1 bench.php                        # per-render and per-request times (JSON)
php -d opcache.enable_cli=1 -d apc.enable_cli=1 stores.php   # assembly stores; needs memcached/redis running
```

For HTTP, point PHP-FPM and nginx at `benchmarks/public` (example configs are in `benchmarks/http/`), then run:

```bash
http/run.sh 10 8
```

The harness compiles every engine's templates first, then measures in a *new* process: opcache won't cache files
written shortly before the process started.
