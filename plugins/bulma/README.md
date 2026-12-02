# phpxe-bulma

[Bulma](https://bulma.io) as a library of phpxe components. It is also the reference example of a phpxe plugin.

```bash
composer require --dev acidtumbleweed/phpxe-bulma
```

The phpxe compiler discovers it automatically. Add the stylesheet to your layout and use the components:

```html
<bulma-stylesheet href="/plugins/acidtumbleweed/phpxe-bulma/bulma.min.css" />   <!-- or omit href for the CDN -->

<bulma-hero color="primary" title="Hello" subtitle="Bulma, as components" />
<bulma-button color="primary" size="large" rounded type="submit">Save</bulma-button>
<bulma-card title="Card" actions="{actions}">Content</bulma-card>
<bulma-pagination current="{page}" total="{pages}" url="/orders?page=%d" />
```

Set `"publicDirectory": "public"` in your `phpxe.json` and `phpxe build` publishes `bulma.min.css` to
`public/plugins/acidtumbleweed/phpxe-bulma/`.

## Modifiers

Every component accepts Bulma's modifiers as attributes and turns them into `is-*` classes:

- `color="primary|link|info|success|warning|danger|light|dark|…"`
- `size="small|medium|large"` (for columns: `size="half"`, `size="4"`, …)
- flags such as `outlined`, `rounded`, `light`, `inverted`, `fullwidth`, `loading`, `striped`, `hoverable`, `boxed`,
  `centered`, `multiline` and more (see `src/Modifiers.php`)

Any other attribute is passed through to the element (`type`, `id`, `data-*`, `aria-*`, …).

## Components

`box`, `breadcrumb`, `button`, `buttons`, `card`, `checkbox`, `column`, `columns`, `container`, `content`, `field`,
`footer`, `hero`, `image`, `input`, `level`, `menu`, `message`, `navbar`, `notification`, `pagination`, `progress`,
`section`, `select`, `stylesheet`, `subtitle`, `table`, `tabs`, `tag`, `tags`, `textarea` and `title`, each prefixed
`bulma-`. Each is a single HTML file in [`components/`](components); read one to see the attributes it takes.

## How the plugin is put together

| File | Role |
|---|---|
| `composer.json` | `"type": "phpxe-plugin"`, so the compiler finds it. |
| `phpxe.json` | Prefix, component folder, the default runtime class, runtime namespace, services and assets. |
| `components/*.html` | One template per component. Compile-time only. |
| `src/Modifiers.php` | Runtime class shared by all components: modifier attributes → `{is}` classes. |
| `src/Pagination.php` | Runtime class for `<bulma-pagination>`; uses the `bulma.pages` service. |
| `src/PageWindow.php` | The `bulma.pages` service (which page links to show). |
| `assets/` | Bulma's CSS (MIT, © Jeremy Thomas), published on build. |

`phpxe build` copies `src/` into the site's `build/runtime/` and registers the service, so sites keep this plugin as a
dev dependency and production never installs it.
