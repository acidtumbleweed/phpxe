# Jetson → phpxe: analysis

This document reviews Jetson as of its last commit (`da59c6c`, "Ignorable Inputs", 2023-10-01), the WIP
[tumbleweed-parser](https://github.com/acidtumbleweed/tumbleweed-parser) (2024-07-21), and what changed in phpxe.
Paths prefixed `Jetson:` refer to the original repository layout.

---

## 1. What Jetson is and how it works

Jetson is an ahead-of-time compiler for HTML templates. Its thesis: a template engine spends most of each request
re-deciding things that never change (where tags start, which parts are static, which elements are special).
Jetson decides once, then executes a precomputed program for every request.

### Pipeline, as implemented

```
Compiler::CompileSource($src)
  └─ CompilerTask (owns a Parser, a ProcessStack and a CompilerState)
       └─ CompilerState::Tick() is called repeatedly until the Parser reaches the end:
            1. Parser::NextParsedElement() scans to the next '<' and reads the name and attributes.
               Each name and attribute-value token goes through InputParser, which recognizes
               [var], {item} and (attr) by their first and last characters and creates Assembly
               input objects directly (NamedVariableInput, CollectionItemInput, ComponentAttributeInput).
            2. Text between the previous and current element is appended to the current HtmlInstruction.
            3. The element is classified:
               - dynamic name, no attributes       → InputInstruction (<[Name]> outputs a variable)
               - registered pattern (if, foreach…) → IPattern::OnBeginParse() returns an instruction
               - registered component              → ComponentInstruction (component index + attribute inputs)
               - anything else                     → appended to the current HtmlInstruction
            4. Instructions that can hold children (IInstructionArray) are pushed onto the compile
               stack; later instructions are appended to the top of the stack until the end tag pops it.
       └─ At the end, each referenced component's template is compiled recursively with
          Compiler::CompileSource() and either embedded or exported to bin/com/<name>.
  └─ new Assembly($instructions, $importer, $componentRegistry)

Exporter: serialize() + gzencode() → .jam   (or var_export → .php)
Runtime:  importer → Assembly → Execute() → InstructionProcessor walks the instruction list and echoes output.
```

### The three libraries

| Library | Role in Jetson | Namespace |
|---|---|---|
| Parser | Lived *inside* the compiler (`Jetson:src/Compiler/Parser`) and emitted Assembly input objects directly, so it was coupled to both. | `Compiler\Parser` |
| Compiler | Tick-based state machine (`CompilerState`, ~900 lines), pattern service, component service, monolog logging of every step. | `Compiler` |
| Assembly | Instructions, inputs, typed variables, component registry, stacks, importers. | `Assembly` |

### The "two copies" of a component

You remembered components working best as two copies: a minimal one in the assembly and a compiler version that
inherits from it. In the last Jetson commit that split exists only partly:

- **Assembly side:** `ComponentMetaData` (name, class, pattern, embedded), `ComponentRegistry` and `IComponent::Process()`.
- **Compiler side:** `ComponentService`/`DefaultComponentSource`, which find the template through a
  `#[FileComponentSource]` attribute on the *runtime* class. An optional, separately configured `pattern` class
  customizes compilation.

The runtime class therefore carried compile-time metadata (its template path attribute), and compile-time
behaviour was a separate, unrelated class. phpxe makes your described design explicit; see §4.

---

## 2. What's good (and kept)

- **The core idea is sound.** Static markup is concatenated at compile time and dynamic values are spliced in by
  position. A static page really does become a single `echo`.
- **Typed variables** (`IntVariable`, `BoolVariable`…) instead of everything-is-a-string.
- **Input syntax** keyed on delimiter pairs (`[]`, `{}`, `()`) and registerable from configuration is a clean,
  extensible idea. phpxe keeps the idea and now uses a single `{}` delimiter for all of it.
- **Patterns** as the extension point for reserved elements (`if`, `foreach`, `vars`, `children`, `is_first`…).
- **Components addressed by index** in a per-assembly registry, with embed-or-export per component.
- **Two export pipelines.** The `var_export` pipeline is the more valuable one: with opcache an assembly loads from
  shared memory. phpxe measured it at ~4× faster than unserialize.
- **Splitting the runtime from the compiler** is the right instinct, and it enables your "deploy only the runtime" goal.

---

## 3. Problems found in Jetson

Severity: 🔴 breaks a feature · 🟠 wrong output or likely bug · 🟡 robustness or design.

**Status: every item below is resolved in phpxe.** Each 🔴 item has a dedicated regression test in
[`tests/RegressionTest.php`](../tests/RegressionTest.php) (R1 to R8), written against the exact failure mode described,
so none of them can quietly come back.

### Runtime (Assembly)

| | Issue | Where (Jetson) | phpxe |
|---|---|---|---|
| 🔴 | **Non-embedded components could not run.** `ComponentInstruction` calls `$componentAsm->ExecuteLinkedAssembly($asm)`, but the signature is `ExecuteLinkedAssembly(Assembly $child)` and it runs `$child->instructions` in `$this`'s context. The arguments are reversed, so it re-runs the *parent's* instructions inside the component (recursion), or throws a TypeError when `$asm` isn't an `Assembly`. | `Instruction/Instructions/ComponentInstruction.php`, `Assembly.php` | ✅ R1: `RegressionTest::testR1_NonEmbeddedComponentsRun` |
| 🔴 | **Nested components resolve to the wrong component.** Each component template is compiled by a fresh `CompileSource()` with its own `ComponentRegistry`, but at runtime its `ComponentInstruction`s index into the *page's* registry. Embedding made it worse: `EmbedAssemblyAtIndex` stores only `$asm->Instructions()`, which drops the template's registry entirely. | `Component/ComponentRegistry.php`, `Compiler/CompilerState.php::_CompileComponents` | ✅ R2: `testR2_NestedComponentsResolveTheRightComponent` |
| 🔴 | **Per-request state lives on the cached Assembly.** The heap (variables), stack and collections are fields of `Assembly`, and the README caches the `Assembly` in APCu. Anything set on it is serialized into the cache or leaks between executions. | `Assembly.php` | ✅ R3: `testR3_ExecutingLeavesTheAssemblyUnchanged` |
| 🔴 | **`InputSequentialMixed` caches its first result forever** (`if ($this->array != null) return $this->array;`). Inside a `<foreach>`, every iteration repeats the first item's values in multi-token attributes, and the value survives into later requests. | `Input/Inputs/InputSequentialMixed.php` | ✅ R4: `testR4_AttributeValuesAreResolvedEveryTime` |
| 🔴 | **`0`, `0.0` and `false` count as "no value".** `IntVariable::HasValue()` and the others use `!= null`, and `HtmlInstruction` fails the render when `!HasValue()`. `<[Count]>` with a count of 0 aborts the page. | `Variable/Variables/*Variable.php` | ✅ R5: `testR5_FalsyValuesRender` |
| 🔴 | **The PHP pipeline exports the wrong object**: `var_export($this, true)` exports the exporter, not `$asm`. Separately, `GenericArrayVariable::__set_state` and `StaticArrayVariable::__set_state` read `$arr['variables']` (and `InputArrayVariable` reads `$arr['inputs']`), but the property is `value`, so a correct export still couldn't be imported. | `Compiler/Pipeline/Export/PhpExporter.php`, `Variable/Variables/*` | ✅ R6: `testR6_PhpPipelineRoundTrips` |
| 🟠 | **No output escaping.** Every variable is echoed raw, which is an XSS hole by default. | `HtmlInstruction`, `InputInstruction` | ✅ Auto-escaping; `HtmlVariable` opts out |
| 🟠 | **`<children />` inside `<if>`/`<foreach>` recurses.** `level` counts *array instructions* on the stack, so inside a component template `<if><children/></if>` resolves level 0 to the `if` itself and re-renders its own children. Children also execute with the component's scope rather than the caller's. | `ChildrenInstruction.php` | ✅ `<children>` targets component frames, renders in the caller's scope |
| 🟠 | `VariableGroup::SetVariable($k, $v, $overwrite)` is inverted: it refuses to write when `$overwrite` is true. | `Variable/VariableGroup.php` | ✅ API replaced (`Set()`) |
| 🟠 | `IfInstruction` treats every string as false, so the README's `<if cond="LoggedIn">` (a static string) is always false. The README also documents a `Conditions()->SetCondition()` API that no longer exists. | `IfInstruction.php`, `README.md` | ✅ Defined truthiness rules + comparisons |
| 🟠 | Component attribute values lose their spaces: `class="a b"` becomes `StaticArrayVariable(['a','b'])` and `Compile()` returns `implode('', …)`, giving `"ab"`. | `InputSequentialStatic`, `StaticArrayVariable` | ✅ Values kept verbatim |
| 🟡 | `ComponentRegistry` stores the *build machine's* absolute export path and `Prime()` ignores import failures, so a moved build directory fails silently, with no error until something else breaks. | `Component/ComponentRegistry.php` | ✅ Paths resolved at runtime; load failures throw |
| 🟡 | Output is echoed as it goes, so a failure halfway leaves half a page and an `InstructionResult::Fail` with no reason. | `InstructionProcessor.php` | ✅ `Render()` buffers and discards on failure |
| 🟡 | `ProcessStack::LastStack()` returns false when the top is at index 0 (`$last == null`). `Count()` and `PeekLevel()` read undefined keys. | `Stack/ProcessStack.php` | ✅ Stack replaced by lexical scopes |
| 🟡 | `InstructionProcessor` loops `while ($result == Pending)` with nothing that can make progress, so any instruction that returns `Pending` hangs the request. | `Instruction/InstructionProcessor.php` | ✅ Removed (instructions return `void`) |

### Compiler and parser

| | Issue | Where (Jetson) | phpxe |
|---|---|---|---|
| 🔴 | **Custom instructions crash the compiler.** `_ConfigureInstructions` calls `$patterns->Register($name, $class)`, but `PatternService::Register` requires a third `CompileLog` argument, which doesn't exist yet: the log is created *after* the configuration in `Compiler::__construct`. | `CompilerConfiguration.php`, `Compiler.php` | ✅ R7: `testR7_CustomPatternsFromConfiguration` |
| 🔴 | The configuration example says `"embedded": true`, but the code reads `embed`. | `CompilerConfiguration.php` | ✅ R8: `testR8_EmbedSettingIsHonoured` |
| 🟠 | `$root . $paths['export'] ?? $default`: `.` binds tighter than `??`, so the default never applies, and a missing key raises a warning. | `CompilerConfiguration::_ConfigureSettings` | ✅ Configuration rewritten |
| 🟠 | Real-world HTML breaks the parser: comments (`<!-- <b> -->`), `<!DOCTYPE>`, a literal `<` in text, `<script>`/`<style>` bodies (`if (a<b)`), single-quoted or unquoted attributes. Whitespace inside attribute values is collapsed. | `Compiler/Parser/Parser.php` | ✅ New parser (`ParserTest`) |
| 🟠 | A global static flag (`Parser::$parsingAttributeQuotes`) tells input patterns whether they're inside an attribute; an early `return false` leaves it stuck at `true`. | `Parser.php`, `ComponentAttributeInputPattern.php` | ✅ Removed (position is passed explicitly) |
| 🟠 | Recursive components (`a` uses `b` uses `a`) recurse until the stack overflows. Each page also recompiles every component template it uses. | `CompilerState::_CompileComponents` | ✅ Recursion reported; templates compiled once |
| 🟡 | `CompilerTask::__construct` does `return $log->LeaveMessage(...)` on an unknown pipeline, leaving the readonly `$pipelineEntry` uninitialized. `CompileSource()` ignores its `$exporter` argument. | `CompilerTask.php`, `Compiler.php` | ✅ Removed |
| 🟡 | Tick-based async compilation (`Pending`, `ParseJobs` with a 64-entry bitmask) adds a lot of complexity for no gain, since PHP runs one thread per request. | `Compiler.php`, `CompilerState.php` | ✅ Removed (single pass) |
| 🟡 | Every parse step is logged through monolog at Debug level, and the compiler can't run without a writable log directory. | `Logging/CompileLog.php` | ✅ Removed |
| 🟡 | Errors carry no source position: you get "Failed to parse open or single element" with no line or column. | throughout | ✅ Every error has file:line:column |

---

## 4. What phpxe changes

### Packaging (your request)

Three Composer libraries in one repository (`packages/assembly`, `packages/parser`, `packages/compiler`), linked for
development by path repositories in the root `composer.json`. A site puts the compiler in `require-dev`, so
`composer install --no-dev` deploys only the runtime. `examples/site` demonstrates this, and it was verified: after a
`--no-dev` install the site renders and `Compiler` doesn't exist.

Dependency direction: **assembly ← compiler → parser**. The assembly and parser packages depend on nothing.

> Publishing them as separate Packagist packages only needs a read-only split per package (e.g. the
> `splitsh-lite`/"monorepo split" GitHub Action pushing `packages/*` to `phpxe-assembly`, `phpxe-parser`,
> `phpxe-compiler` repos). Development stays in this repository.

### Assembly (runtime)

- **`Assembly` is immutable; request state moved to `Context`.** Variables, scopes, loop cursors and component frames
  are per-request. One assembly can be cached and run concurrently by any number of contexts.
- **Component execution is fixed and scoped correctly.** Each frame records the component's assembly, so nested
  templates use their own registry. Embedded components keep their full `Assembly`. Attribute values are resolved
  in the *caller's* scope and become the component's local variables; children and slots also render in the
  caller's scope.
- **Inputs resolve fresh every time** (no caching). An undefined variable or index throws an `AssemblyException`
  that names it (`Undefined index {user[address][zip]}.`), except in `<if cond>` (missing is false) and with the
  optional form `{name?}`.
- **Lexical scoping.** A component template sees its own attributes, its own loop variables and the globals, never
  the caller's loop variables. Collections are no longer a separate registry: any array or `Traversable` variable
  can be looped over.
- **Auto-escaping.** All dynamic output goes through `htmlspecialchars`; `HtmlVariable` is the explicit opt-out.
- **`Render()`** buffers output and discards it on failure. **`Execute()`** streams.
- `AssemblyLoader` resolves `build/<name>` at runtime (build directories can move), memoizes, and can cache in APCu.
- One generic `__set_state` (`RestoresState` trait) replaces 35 hand-written factories, and the PHP pipeline
  round-trips (tested).
- Instructions return `void` and throw on error. There is no Pending/Fail result to check at every step.

### Parser

Rebuilt on the tumbleweed-parser approach: **pure data, no dependencies.** It returns a flat stream of `TextNode` and
`ElementNode` (with `Attribute`s whose values are `TextValue`/`InputValue` segments) plus line and column positions.
It handles comments, doctypes, literal `<`, raw `<script>`/`<style>` content, all three attribute quoting styles,
inputs as names (`<{tag}>`, `<button {...rest}>`), inputs *inside* attribute values (`href="/post/{post[id]}"`) and
`{variables}` in text, none of which Jetson could do. Braces that don't look like a variable stay text
(`x-data="{ open: false }"`), and comments, scripts and styles are never interpolated. PHP tags are rejected with a
message. Concatenating every node's `Raw()` reproduces the source byte for byte (tested).

### Compiler

- A straight loop over parser nodes with a stack of open phpxe elements. HTML tags aren't tracked, so `<li>`, `<p>`
  and `<br>` without end tags work, and static HTML elements are copied *verbatim*, which preserves formatting.
  Mismatched phpxe tags report both positions: `</if> found, but <foreach> (opened at 3:5) is still open (page.html:7:1)`.
- Components are compiled once per `Compiler` and shared, and recursion is detected (`a -> b -> a`).
- **Two-copy components, as you described them:** write `PostCard extends Component` (runtime), then
  `PostCardCompiler extends PostCard implements ICompilerComponent` (template plus anything compile-time). The registry
  stores the nearest ancestor that isn't a compiler component, and a test asserts that compiled assemblies contain no
  compiler or parser classes. Template-only components (`components/<name>.html`) and `#[Template('file.html')]` are
  also supported.
- `Build(pages, out)` compiles a site; the `vendor/bin/phpxe build` CLI wraps it. Files are written atomically
  (temp file, then rename), so a live site never reads a half-written assembly.
- Configuration from JSON or an array, with relative paths resolved against the config file. Logging and the
  tick/async machinery were removed.

### Syntax (decided)

| Jetson | phpxe |
|---|---|
| `<[Name]>`, `attr="[Name]"` | `{name}` anywhere: text, attribute values, `<{name}>` |
| `{field}` (current collection item) | `<foreach collection="{posts}" as="post">` then `{post[field]}` |
| `(title)` (component attribute) | `{title}`: attributes are variables inside the component |
| `(*)`, `(* - a, b)` | `{...attributes}`, and `{...rest}` (attributes the template doesn't use by name); `{...map}` for any array |
| `<vars path="a/b">` | removed; index instead: `{a[b][c]}` |
| collections via `AddCollection()` | any array/`Traversable` variable via `Set()` |
| `<if cond>` truthiness only | plus `<elseif />`, `<else />`, `eq`/`gt`/`gte`/`lt`/`lte` |
| | new: `{name?}`, `key="i"`, `<foreach>…<else />`, named `<slot>`s, `class:name="{a} eq {b}"` |

### Not carried over (yet)

- **Component compile hooks** (Jetson's per-component `pattern`) aren't implemented yet. `ICompilerComponent` is
  where they'll go (see the roadmap).
- **Compile statistics** (`CompileTaskStats`) were dropped. They're easy to re-add if you used them.

---

## 5. tumbleweed-parser review

What it gets right, and phpxe adopted: data-only output, so it's reusable by tools other than the compiler; position
tracking for errors; a node model.

Adopted later: `{name}` for variables (with `[]` for indexing).

Deferred by decision: `:Class.Method(args)` and `:Class.Property` (calling PHP from markup).

Bugs to know about if you keep developing it:

- `ParseNodes()` pushes the `ParsedElement` (not the `ElementNode`) onto the stack, then calls `PushChild()` on
  it, a fatal error on the first nested element. It also pops on `CLOSED` (self-closing) rather than `END`.
- `_ParseElementAttributes()` does `if ($this->_ReadToInstance('"/>')) return false;`, which bails on *success*.
- `_ReadNextWord()` checks the escape characters against the accumulated word (`$str`) instead of the new character
  (`$next`).
- `_ReadUntilNextNonWhiteSpace()` and `_PeekNextNonWhiteSpace()` return `true` where callers expect a character or index.
- Text between elements isn't captured, so it can't reproduce a document yet.

---

## 6. Recommendations and roadmap

1. ~~Decide the value syntax~~ Done: `{name}` and `[key]` indexing. Class and method calls are deferred.
2. ~~**Code generation as a third pipeline.**~~ Done: `--format=native` (now the default); see
   [BENCHMARKS.md](BENCHMARKS.md). This is where the name "PHP Executable" leads. Instead of exporting an
   object graph, emit a PHP function per assembly (`echo '<h1>', $e($ctx->v('Title')), '</h1>';`). With opcache and
   JIT that removes nearly all remaining runtime overhead, and the current instruction set maps onto it one to one.
3. **Dev-mode loader** (opt-in, compiler package): an `AssemblyLoader` that recompiles a page when its source is
   newer than its assembly. This covers "no compiling in production unless the user wants it".
4. **Template ergonomics:** ~~`<else>`, named slots~~ (done). Still open:
   - ~~conditional classes~~ (done: `class:active="{a} eq {b}"`); conditional values for other attributes;
   - default attribute values for components;
   - variable indexes (`{posts[{i}]}`);
   - safe JSON output of variables inside `<script>` (`json_encode` with the HTML-safe flags).
5. **Component assets:** let a component ship CSS/JS that the compiler collects into per-page bundles. That completes
   the "PHP, HTML, CSS and JavaScript" story.
6. **Compile-time constants:** variables known at build time (site name, asset hashes) folded into static markup.
7. ~~**Plugins**~~ Done: Composer packages of type `phpxe-plugin`, with [phpxe-bulma](https://github.com/acidtumbleweed/phpxe-bulma) as the reference.
8. **Publish:** split the packages for Packagist and tag `v0.1.0`. Add CI (GitHub Actions running `composer test`
   on PHP 8.2–8.4).
