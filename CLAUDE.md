# phpxe: notes for Claude

HTML components compiled ahead of time. PHP 8.2+, no runtime dependencies. README.md is the user guide (syntax,
components, compiler, assembly, plugins); this file is the map for changing phpxe itself.

- **Three libraries in one repo** (`packages/*`, one root composer.json that `replace`s them): `parser` (HTML with
  `{variables}` → nodes, `Parser`, `Node\*`, `Value\*`), `compiler` (nodes → an `Assembly`: `Compiler`,
  `CompileContext` walks elements, `Pattern\Patterns\*` = `<if>`, `<foreach>`, `<children>`, `<slot>`…, `Export\*`
  writes build files, `Native\NativeGenerator` turns an assembly into PHP code, `Plugin\PluginDiscovery` reads
  plugins from Composer), `assembly` (the ONLY runtime package: `AssemblyLoader`, `Assembly`, `Context`,
  `Instruction\*`, `Input\*`, `Variable\*`, `Native\Runtime`). The assembly package must never depend on the
  parser or compiler: production installs it alone.
- **Two execution modes that must stay identical**: interpreted (an assembly's instruction graph: each `IInput`'s
  `Resolve()`, each instruction's `Process()`) and native (`NativeGenerator` emits closures that call `Native\Runtime`
  helpers, named `R` in generated code). A new input or instruction = its class (with `RestoresState`, so the `php`
  exporter's `var_export` works) + a branch in `NativeGenerator` (`Value()`, and `Output()` if it prints markup) +
  the matching `Runtime` helper, shared by both modes where possible. Run the suite in both:
  `composer test` and `PHPXE_NATIVE=1 composer test`. Generated code is a public contract with older builds: keep
  old `Runtime` signatures working (see `Runtime::Var`, kept for native ABI 1) and add new helpers instead.
- **Generated code**: every string from a template goes out through `var_export` (`NativeGenerator::Literal`), never
  concatenated into code. Values are escaped with `htmlspecialchars(…, Runtime::ESCAPE_FLAGS, 'UTF-8')`; only
  `HtmlVariable` is written raw.
- **Security lines (keep them)**:
  - Element and attribute names from variables go through `TagNameInput`/`AttributeNameInput` (`Check()`), spread
    keys too: a value can never add attributes or markup.
  - URL attributes (`UrlInput::ATTRIBUTES`, `data` on `<object>`) whose value comes from a variable are wrapped in a
    `UrlInput` by `CompileContext::HtmlElement` and checked by `Runtime::Url`/`IsSafeUrl` (relative, a scheme in
    `Runtime::$urlSchemes`, or a data: image (not SVG)/audio/video; else `Runtime::UNSAFE_URL`). Spreads check the
    same keys. The check decodes character references the way a browser does. An attribute whose NAME is a variable
    too (`<a {attr}="{url}">`) compiles to a `DynamicAttributeInput`, and `Runtime::Attr` applies the same URL check
    once the name is known (and refuses `srcdoc`); a static `srcdoc="{x}"` is a compile error.
  - `AssemblyLoader::Load` refuses names that aren't a path inside the build (`IsValidName`) before touching disk.
    `AssemblyLoader::InMemory()` (what `Compiler::Loader()` returns) has no folder at all: it never includes a
    `runtime.php` or reads a file, so compiling in memory never touches the system temp dir.
  - Not covered by escaping (documented in README "Escaping"): `on*` attributes, `style`, `<script>`/`<style>` bodies.
  - A build folder is trusted like PHP code (`.php` assemblies are code). `.pxe` is `unserialize`d with
    `allowed_classes` = the class names found in the file, each checked by `SerializedImporter::IsAllowed`
    (`CLASSES`, or an existing IInstruction/IInput/IVariable): anything else refuses the whole file.
  - `<foreach>` over a Traversable goes through `LoopItems::From` in both modes (an array when the keys fit one, else
    a Countable iterator of pairs), so generated code's `count()` + `foreach` never loses an item.
  - `Context::RawGlobals()` (what natively compiled components receive as globals) follows
    `VariableGroup::Version()`, so a global a component class sets mid-render reaches the components after it in both
    modes; a page's own generated code still holds the array it started with.
- **Builds**: `Compiler::Build($pages, $out)` mirrors pages/ into build/, exports non-embedded components to
  `com/<name>`, bundles plugin runtime code (`runtime.php`), publishes assets, and records its assemblies in
  `Compiler::BUILD_LIST` (`.phpxe-build.json`); the next build removes listed names that are gone (`RemoveStale`),
  never other files. `Compiler::CompileAll($pages)` is the compile half on its own (sorted, writes nothing: used by
  `Build`, `phpxe check` and tests). `bin/phpxe` has `build`, `check`, `--help`, `--version`, `--watch` (polls
  the pages, every component's folder, plugin folders and phpxe.json twice a second, mtime + size) and `--json` (one
  object per run: ok/command/built|pages/components/warnings/ms, or ok false + error/file/line/column parsed from the
  message's "(file:line:column)" tail); `check` also runs the native generator unless `--format` is php/pxe; exit 1
  = compile error, 2 = usage. `CompilerConfiguration` collects unknown-key `Warnings()` (with a "did you mean"); the bin
  prints them. `Compile()` drops a leading UTF-8 BOM. APCu keys include the assembly FILE's mtime (`Stamp`), not
  the folder's.
- **Errors** name the template and line (`CompileException`, `AssemblyException`, `VariableInput::Undefined`);
  keep messages plain and actionable ("isn't an assembly name: …", "requires a name=\"...\" attribute").
- **Style**: PascalCase methods, `I`-prefixed interfaces, Allman braces, one class per file, a doc comment on every
  class saying what it is for and on anything not obvious. Tests in `tests/` (PHPUnit; `TestCase::Render()` compiles
  and renders in the current mode; `RegressionTest` for security and bug fixes). Benchmarks: `benchmarks/`,
  results in docs/BENCHMARKS.md (rerun after changing generated code or `Runtime`).
- **Portable by design**: paths through `DIRECTORY_SEPARATOR`/`str_replace('\\', '/')` where they become names (join a
  directory and a relative path with `ComponentDefinition::Join`/`AssemblyLoader::Join`: inside `phar://` it's always `/`),
  `ComponentDefinition::IsAbsolute` knows drive letters and UNC, `.gitattributes` forces LF, CI runs Ubuntu (8.2–8.4) and Windows
  (8.3), then builds examples/site with the CLI and fetches it through `php -S` on every runner. Don't rely on case-insensitive file systems, `rename()` over an open file, or `mkdir` modes. The latest
  audit (fixed + backlog) is docs/AUDIT-2026-12.md: add to its backlog rather than a new file.
- **Releases fan out**: a `v*` tag runs `.github/workflows/notify-consumers.yml` (secret `PHPXE_UPDATES_TOKEN`), a
  `repository_dispatch` to `.github/phpxe-consumers.txt` + the token owner's repos with topic `built-with-phpxe`
  (nobody else's: a dispatch needs write access, so other people's repositories run the same workflow on a weekly
  `schedule` instead; xe-developer writes it that way); each calls the reusable `update-phpxe.yml` (composer update → tests → PR `phpxe-update/<version>`, closing older open ones;
  `merge: true` squash-merges; a repo without a tracked composer.lock = a library: fresh install, tests, no PR).
  docs/UPDATES.md. Keep `update-phpxe.yml`'s inputs backwards compatible: consumers call it `@main`.
- Downstream: xepress, xe-developer and the phpxe-desktop examples use phpxe from `dev-main`; a change to template
  output can break their tests, so run them against a changed phpxe (copy `packages/` into their
  `vendor/acidtumbleweed/phpxe/packages`, rebuild, test, then restore).
