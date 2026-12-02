# phpxe example site

Shows the intended workflow: **compile locally, deploy only the runtime.**

```
pages/        page templates      -> compiled to build/<name>.php
components/   template components -> <layout>, <post-card> (layout is template-only)
src/          runtime component classes (PostCard) + compile-time halves (PostCardCompiler)
public/       front controller: loads assemblies from build/ and executes them
phpxe.json    compiler configuration
```

## Develop

```bash
composer install
composer build      # phpxe build pages build --config=phpxe.json --format=php
composer serve      # http://localhost:8000
```

## Deploy

```bash
composer install --no-dev --optimize-autoloader
```

`--no-dev` drops `phpxe-compiler` and `phpxe-parser`; the server gets `phpxe-assembly`, `src/`, `public/` and `build/`.
`PostCardCompiler` can't even be loaded there (its interface lives in the compiler package), and it doesn't need to be:
compiled assemblies only reference `PostCard`.
