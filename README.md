# Newsroom Studio

A working slice of a **Methode → Gutenberg newsroom migration**, built on the
WordPress VIP stack with React, TypeScript and `@wordpress/data`.

It is deliberately scoped to mirror a real newsroom platform migration: getting
legacy structured content **into** clean Gutenberg blocks, and getting block
content **out** to a performant front end via **Pug** — with the custom blocks
and editor UX a high-pressure newsroom actually needs.

---

## Why this exists

Legacy editorial systems such as **Methode (EidosMedia)** store articles as rich,
namespaced XML — headline, standfirst, byline, dateline, body flow, pull quotes,
fact boxes, media with credits. Migrating that into a modern Gutenberg editor has
two hard transformation problems:

1. **In:** parse decades of legacy XML into *native, valid* Gutenberg blocks —
   reliably, idempotently, at scale.
2. **Out:** render block content through a decoupled template layer (here, **Pug**)
   without coupling the front end to WordPress theming.

Newsroom Studio solves a vertical slice of both, end to end.

## What it does

| Capability | Where |
|---|---|
| **Methode XML → Gutenberg transformer** — parse → normalised model → serialized blocks; idempotent WP-CLI command + admin importer | [`includes/`](wp-content/plugins/newsroom-studio/includes/) |
| **Custom newsroom blocks** (React + TypeScript, server-rendered) — Key Facts, Byline & Dateline, Sourced Pull Quote, Newsroom Figure | [`src/blocks/`](wp-content/plugins/newsroom-studio/src/blocks/) |
| **Editorial-empathy sidebar** — live read-time, attributed-source count, missing-alt-text and embargo warnings via `@wordpress/data` | [`src/editorial/sidebar.tsx`](wp-content/plugins/newsroom-studio/src/editorial/sidebar.tsx) |
| **Headless Pug renderer** — pulls raw block markup over REST, parses the block grammar, renders Pug templates | [`pug-renderer/`](pug-renderer/) |

## Architecture

```
  Methode XML                WordPress (VIP-style plugin)                 Headless front end
 ┌────────────┐   parse    ┌───────────────────────────┐   REST /       ┌──────────────────┐
 │ <methode:  │ ─────────▶ │ Methode_Parser             │   newsroom/v1  │ render.js        │
 │  article>  │            │   → intermediate model     │ ─────────────▶ │  parse blocks    │
 │  headline  │            │ Block_Serializer           │  (raw blocks)  │  → view model    │
 │  byline    │ serialize  │   → core/* + newsroom/*    │                │  → Pug templates │
 │  body…     │ ─────────▶ │ Migrator (idempotent)      │                │  → article.html  │
 └────────────┘            │   wp_insert_post()         │                └──────────────────┘
                           │                            │
        WP-CLI ───────────▶│ wp newsroom migrate        │   Gutenberg editor:
        Admin UI ─────────▶│ Tools → Methode Importer   │   server-rendered blocks +
                           └───────────────────────────┘   "Newsroom checks" sidebar
```

Prose maps to stable **core blocks** (`paragraph`, `heading`); everything
editorial maps to **dynamic, server-rendered `newsroom/*` blocks**. Dynamic
blocks store only attributes in the block delimiter, so migrated content is
*always* valid in the editor and exposes clean data to the Pug layer.

## Quickstart

```bash
# 1. Boot WordPress + MySQL + WP-CLI
docker compose up -d

# 2. Build the blocks + sidebar (TypeScript → build/)
cd wp-content/plugins/newsroom-studio && npm install && npm run build && cd -

# 3. Activate the plugin
docker compose run --rm wpcli wp plugin activate newsroom-studio

# 4. Migrate the sample Methode article (idempotent — safe to re-run)
docker compose run --rm wpcli wp newsroom migrate \
  wp-content/plugins/newsroom-studio/samples/methode-article.xml

# 5. Render it headless through Pug → pug-renderer/out/article-<id>.html
cd pug-renderer && npm install && node render.js <postId>
```

Then open **http://localhost:8080/wp-admin** to edit the migrated draft, or use
**Tools → Methode Importer** to paste XML and watch the block markup generate.

> `build/` is committed, so the plugin runs on clone without a build step.

## VIP-readiness notes

- **Idempotent, batchable migration** — `wp newsroom migrate` keys on the Methode
  GUID in post meta; re-runs *update* rather than duplicate. Supports `--dry-run`
  and multiple files. This is the production path; the admin UI shares the same
  `Migrator` engine.
- **Output escaping** — every server render escapes via `esc_html` / `esc_attr` /
  `esc_url` / `wp_kses_post`; block wrappers use `get_block_wrapper_attributes()`.
- **Server-rendered blocks** — no save/validation drift; consistent front-end
  markup; clean attribute data for headless consumers.
- **Typed, modern editor code** — TypeScript, `apiVersion: 3` `block.json`,
  `@wordpress/data` selectors, i18n-wrapped strings.
- **Coding standards** — `phpcs.xml.dist` targets the `WordPress-VIP-Go` ruleset
  (`composer install && composer lint`).

## Project structure

```
wp-content/plugins/newsroom-studio/
  newsroom-studio.php          Plugin bootstrap (block + asset + REST + CLI wiring)
  includes/
    class-methode-parser.php   Methode XML → intermediate model
    class-block-serializer.php Model → serialized Gutenberg blocks
    class-migrator.php         Idempotent parse→serialize→upsert engine
    class-migrate-command.php  WP-CLI: wp newsroom migrate
    class-admin-importer.php   Tools → Methode Importer screen
    class-rest-blocks.php      GET /newsroom/v1/article/<id> (raw blocks)
  src/
    blocks/{key-facts,byline,pull-quote-sourced,figure}/   React+TS, server-rendered
    editorial/sidebar.tsx      "Newsroom checks" PluginSidebar
  samples/methode-article.xml  Representative Methode export
pug-renderer/                  Standalone Node app: blocks → Pug → HTML
```

