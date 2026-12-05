# Aurelith Surfaces: a custom WordPress block theme

![WordPress](https://img.shields.io/badge/WordPress-block%20theme-21759b) ![Interactivity API](https://img.shields.io/badge/Interactivity-API-3858e9) ![Tests](https://img.shields.io/badge/e2e-27%20passing-2e7d32) ![Accessibility](https://img.shields.io/badge/axe-0%20issues-2e7d32) ![No page builder](https://img.shields.io/badge/page%20builder-none-555)

A premium marketing and catalog site for **Aurelith**, a fictional quartz and porcelain surface brand. Everything is built from scratch: a full-site-editing block theme plus one small companion plugin. No page builder and no third-party plugins.

**[▶ Open the live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/abdulquyyum14597-code/aurelith-wordpress/main/blueprint.json)**

The demo runs in WordPress Playground, in your browser, with nothing to install. The first load takes about 20 seconds while WordPress boots.

![Home page](docs/home.webp)

**Contents:** [Features](#what-the-site-does) · [Architecture](#how-its-built) · [Project structure](#project-structure) · [Quality](#quality) · [Run locally](#run-it-locally) · [Install](#install-on-a-real-wordpress-site) · [Credits](#credits)

## What the site does

| | |
|---|---|
| **Surface catalog** | 16 surfaces, filtered by colour, pattern, collection and material instantly with no reload. Filters are kept in the URL so a filtered view can be shared. |
| **Sample basket** | Pick up to 4 free samples from any page. The basket survives navigation, and the request is stored as a private lead in wp-admin. |
| **Compare** | Pin up to 3 surfaces and see their specs side by side. |
| **Room preview** | Swap any surface onto a real kitchen island, which is clip-pathed and blended so the photo's own light and shadow stay. |
| **Style finder** | A 3-question quiz that ranks surfaces by fit and budget. |
| **Transparent pricing** | Every surface shows a $–$$$$ price band. Most brands in this space hide prices behind a dealer call. |
| **Product pages** | Gallery, finish and thickness options, spec, edge-profile, care and room tabs, and similar surfaces. |
| **Where to buy** | A dealer list filtered by state. |
| **Content** | Journal, inspiration gallery, care and warranty, sustainability, professionals, FAQ, contact. |
| **Light and dark mode** | Follows the system setting, with a toggle that is remembered and never flashes on load. |

<p><img src="docs/catalog.webp" width="49%" alt="Catalog with filters"> <img src="docs/detail.webp" width="49%" alt="Product page"></p>

## How it's built

- **Block theme** ([theme/aurelith](theme/aurelith)): design tokens in `theme.json` (colour roles, a fluid type scale, a spacing scale), HTML templates and template parts, and one stylesheet. Editors can change every page in the Site Editor.
- **Companion plugin** ([plugin/aurelith-core](plugin/aurelith-core)):
  - a `surface` custom post type with `collection`, `colour` and `pattern` taxonomies and typed post meta
  - 11 dynamic blocks rendered on the server and made interactive with the core **Interactivity API**. One shared store, no React build and no jQuery.
  - `POST /wp-json/aurelith/v1/lead` for samples, contact and newsletter, with schema validation, a honeypot, a per-IP rate limit and private storage
  - an idempotent seed script that writes all demo content
- **Design system:** one variable font (Schibsted Grotesk, self-hosted), cool mineral greys with a single patina-green accent, and a 2px "eased edge" radius taken from how stone is cut. Every surface appears as the same object, a physical sample chip with a punched hole and a stamped code.

## Project structure

```
theme/aurelith/        Block theme: theme.json, templates, parts, fonts, images
plugin/aurelith-core/  Post type, taxonomies, dynamic blocks, REST API, seed content
e2e/                   Playwright end-to-end and accessibility tests
tools/                 Local server, image optimiser, screenshot helpers
replica/               Recon notes, feature matrix and design tokens
blueprint.json         One-click WordPress Playground demo
docs/                  README screenshots
```

## Quality

| Check | Result |
|---|---|
| End-to-end tests (Playwright) | **27 passing**: every page, filters, basket limit, compare, quiz, room preview, forms, 404, mobile overflow |
| Accessibility (axe-core) | **0** serious or critical issues on all 17 pages. Lighthouse accessibility 98–100. |
| Lighthouse best practices / SEO | **100** / 92–100 |
| Colour contrast | All text pairs pass WCAG AA in light **and** dark mode (`replica/design/tokens*.json`) |
| Images | 3.5 MB total. WebP, 480px chip thumbnails, `srcset` on large photos. |

Lighthouse performance on the local Playground server is held back by about 3s of server time, because PHP runs in WebAssembly there. The front end itself paints the hero in about 0.5s after that. On normal hosting with page caching, expect 90+.

## Run it locally

You need Node 20+. No PHP, MySQL or Docker required.

```bash
npm install
bash tools/serve.sh            # WordPress at http://127.0.0.1:9400 with theme + plugin mounted live
npx playwright install chromium
npx playwright test            # full e2e + accessibility suite
```

## Install on a real WordPress site

1. Copy `plugin/aurelith-core` to `wp-content/plugins/` and activate it.
2. Copy `theme/aurelith` to `wp-content/themes/` and activate it.
3. Optional demo content: `wp eval 'aurelith_seed();'`
4. Set permalinks to "Post name".

## Credits

Photos from Unsplash (photographer list in [CREDITS.md](CREDITS.md)). Icons from Lucide. Font: Schibsted Grotesk (OFL).

Aurelith is a fictional brand. The products, prices, dealers and testimonials are invented for this demo. 
