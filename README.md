# Newsroom Studio

A working slice of a **Methode → Gutenberg newsroom migration**, built on the
WordPress VIP stack with React, TypeScript and `@wordpress/data`.

It is deliberately scoped to mirror a real newsroom platform migration: getting
legacy structured content **into** clean Gutenberg blocks, and rendering those
blocks **out** to HTML through **Pug templates executed server-side** (via
[`pug-php/pug`](https://packagist.org/packages/pug-php/pug) / Phug) inside the
WordPress PHP rendering lifecycle — with the custom blocks and editor UX a
high-pressure newsroom actually needs.

---

## Why this exists

Legacy editorial systems such as **Methode (EidosMedia)** store articles as rich,
namespaced XML — headline, standfirst, byline, dateline, body flow, pull quotes,
fact boxes, media with credits. Migrating that into a modern Gutenberg editor has
two hard transformation problems:

1. **In:** parse decades of legacy XML into *native, valid* Gutenberg blocks —
   reliably, idempotently, at scale.
2. **Out:** transform Gutenberg block data into the view models a **Pug template
   layer** expects, and render it **server-side** (Phug) within WordPress's
   request — keeping markup a single source of truth, cacheable, and decoupled
   from PHP theming. (This is the "Gutenberg → Pug" transformation the role names.)

Newsroom Studio solves a vertical slice of both, end to end — on the WordPress
VIP stack (server-rendered PHP, enterprise-cached), **not** headless.

## What it does

| Capability | Where |
|---|---|
| **Methode XML → Gutenberg transformer** — parse → normalised model → serialized blocks; idempotent WP-CLI command + admin importer | [`includes/`](wp-content/plugins/newsroom-studio/includes/) |
| **Custom newsroom blocks** (React + TypeScript, server-rendered) — Key Facts, Byline & Dateline, Sourced Pull Quote, Newsroom Figure | [`src/blocks/`](wp-content/plugins/newsroom-studio/src/blocks/) |
| **Editorial-empathy sidebar** — live read-time, attributed-source count, missing-alt-text and embargo warnings via `@wordpress/data` | [`src/editorial/sidebar.tsx`](wp-content/plugins/newsroom-studio/src/editorial/sidebar.tsx) |
| **Server-side Pug rendering** — each block's `render_callback` builds a view model and renders a `.pug` template via Phug, with a compiled-template cache | [`includes/class-pug-renderer.php`](wp-content/plugins/newsroom-studio/includes/class-pug-renderer.php), [`templates/pug/`](wp-content/plugins/newsroom-studio/templates/pug/) |

## Architecture

```
  Methode XML            WordPress VIP (one plugin, server-rendered PHP)
 ┌────────────┐  parse  ┌──────────────────────────────────────────────────────┐
 │ <methode:  │ ──────▶ │ Methode_Parser → Block_Serializer → Migrator (idempotent)
 │  article>  │         │      wp_insert_post()  ── triggered by ──┐             │
 │  headline  │         │                           WP-CLI / Tools → Importer    │
 │  byline    │         │                                                        │
 │  body…     │         │  post_content (core/* + newsroom/* blocks)             │
 └────────────┘         │            │                                           │
                        │   render lifecycle (cacheable)                         │
                        │            ▼                                           │
                        │   block render_callback → view model → Pug_Renderer    │
                        │            (Phug, compiled-template cache) → HTML       │
                        │                                                        │
                        │   Gutenberg editor: editable blocks + "Newsroom checks"│
                        └──────────────────────────────────────────────────────┘
```

Prose maps to stable **core blocks** (`paragraph`, `heading`); everything
editorial maps to **dynamic, server-rendered `newsroom/*` blocks**. Dynamic
blocks store only attributes in the block delimiter, so migrated content is
*always* valid in the editor — and at render time each block builds a view model
that a **Pug template** turns into HTML, server-side, within the VIP request.

## Quickstart

```bash
# 1. Boot WordPress + MySQL + WP-CLI
cp .env.example .env && docker compose up -d

# 2. Install dependencies for the plugin
cd wp-content/plugins/newsroom-studio
npm install && npm run build          # blocks + sidebar (TypeScript → build/)
docker run --rm -v "$PWD:/app" composer:2 install --no-dev --ignore-platform-reqs
cd -

# 3. Activate the plugin
docker compose run --rm wpcli wp plugin activate newsroom-studio

# 4. Migrate the sample Methode article (idempotent — safe to re-run)
docker compose run --rm wpcli wp newsroom migrate \
  wp-content/plugins/newsroom-studio/samples/methode-article.xml
```

Then open **http://localhost:8080/wp-admin** to edit the migrated draft, or use
**Tools → Methode Importer** to paste XML and watch the block markup generate.
The front end (e.g. `http://localhost:8080/?p=<id>`) renders each block through
its server-side Pug template.

> `build/` is committed, so the plugin runs on clone without the JS build.
> Composer installs Phug into `vendor/` (gitignored); compiled `.pug` templates
> are cached under `wp-content/uploads/newsroom-pug-cache/`.

## VIP-readiness notes

- **Idempotent, batchable migration** — `wp newsroom migrate` keys on the Methode
  GUID in post meta; re-runs *update* rather than duplicate. Supports `--dry-run`
  and multiple files. This is the production path; the admin UI shares the same
  `Migrator` engine.
- **Server-side Pug in the render lifecycle** — blocks render through Phug
  (`pug-php/pug`) during the normal PHP request, not a headless tier. Compiled
  templates are cached to disk (`upToDateCheck => false` + a pre-warmed cache in
  production); `.pug` files are the single source of component markup.
- **Output escaping** — plain text is escaped in-template by Phug (`=`); rich
  fields are pre-sanitised with `wp_kses_post` and emitted raw (`!=`); URLs use
  `esc_url_raw`; wrappers come from `get_block_wrapper_attributes()`.
- **Server-rendered blocks** — no save/validation drift; consistent markup;
  attributes stay the single source of truth that the Pug layer consumes.
- **Caching** — Phug compiled-template cache sits behind VIP's page cache / CDN,
  so server-side rendering stays cheap at masthead traffic.
- **Multisite-ready** — designed to drop into a multisite network (the masthead
  model); the migration command and blocks are site-agnostic.
- **Typed, modern editor code** — TypeScript, `apiVersion: 3` `block.json`,
  `@wordpress/data` selectors, i18n-wrapped strings.
- **Coding standards** — `phpcs.xml.dist` targets the `WordPress-VIP-Go` ruleset
  (`composer install && composer lint`).
- **"NewPress"** — this mirrors the shape of News Corp's internal WordPress-on-VIP
  platform; the patterns here (custom blocks, server-side templating, idempotent
  migration) are the building blocks such a platform standardises.

## Project structure

```
wp-content/plugins/newsroom-studio/
  newsroom-studio.php          Plugin bootstrap (autoload + block + asset + CLI wiring)
  includes/
    class-methode-parser.php   Methode XML → intermediate model
    class-block-serializer.php Model → serialized Gutenberg blocks
    class-migrator.php         Idempotent parse→serialize→upsert engine
    class-migrate-command.php  WP-CLI: wp newsroom migrate
    class-admin-importer.php   Tools → Methode Importer screen
    class-pug-renderer.php     Phug service: view model → .pug → cached HTML
  templates/pug/               Server-side Pug templates, one per block
  src/
    blocks/{key-facts,byline,pull-quote-sourced,figure}/   React+TS; render.php → Pug
    editorial/sidebar.tsx      "Newsroom checks" PluginSidebar
  samples/methode-article.xml  Representative Methode export
```

## Demo walkthrough

1. **Tools → Methode Importer** → *Load sample article* → *Transform & create draft*.
   Show the generated block markup, then open the draft.
2. In the editor: the byline, sourced pull quote, fact box and figure are native,
   editable blocks. Open **Newsroom checks** (sidebar) — read time, source count,
   alt-text warning. Clear an image's alt text to trigger the warning live.
3. In a terminal: `wp newsroom migrate … ` then re-run to show idempotency.
4. Open the published article on the front end — every newsroom block is rendered
   server-side by its `.pug` template (Phug), inside the normal WordPress request.
   Show `templates/pug/*.pug` and the `wp-content/uploads/newsroom-pug-cache/`
   compiled output to make the "Gutenberg → Pug, server-side" path concrete.
