# Africa Multiple — DRE · Omeka S theme

[![latest release](https://img.shields.io/github/v/release/AM-Digital-Research-Environment/DRE-theme?label=release&color=009260&logo=git&logoColor=white)](https://github.com/AM-Digital-Research-Environment/DRE-theme/releases/latest)
[![Omeka S v4.2.1+](https://img.shields.io/badge/Omeka%20S-v4.2.1+-8a1f1f)](https://omeka.org/s/)
[![PHP v8.1+](https://img.shields.io/badge/PHP-v8.1+-605F8E?logo=php&logoColor=white)](https://www.php.net/)
[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-009260.svg)](LICENSE)

The **Digital Research Environment** theme for the [Africa Multiple Cluster of Excellence](https://www.africamultiple.uni-bayreuth.de/) (University of Bayreuth) — a *“Scholarly Modernism”* design system for the Cluster’s Omeka S archive. Warm and scholarly, built on a modern **OKLCH design-token** foundation with first-class **light and dark modes** and the Cluster’s Uni-Grün brand identity.

> 📐 Product context: **[`PRODUCT.md`](PRODUCT.md)** · portable design system: **[`DESIGN.md`](DESIGN.md)** · cross-module contract: **[`docs/DESIGN-INTEGRATION.md`](docs/DESIGN-INTEGRATION.md)** (tokens and shared behaviour) and **[`docs/INTEGRATION-CONTRACT.md`](docs/INTEGRATION-CONTRACT.md)** (helpers, services and names) · Impeccable evaluation programme: **[`docs/history/IMPECCABLE-ROADMAP.md`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/history/IMPECCABLE-ROADMAP.md)** · design/token audit and breaking-change register: **[`docs/history/AUDIT.md`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/history/AUDIT.md)** · release notes: **[`CHANGELOG.md`](CHANGELOG.md)**

## Features

- **Research tools** — shareable connection filters and title searches, record contents with section permalinks, and an optional browser-local shortlist with citation details, Undo clear, and Markdown/CSV/JSON exports. See the [2.32.0 notes in the changelog](CHANGELOG.md#2320---2026-10-05).
- **Single-seed brand engine** — one Uni-Grün seed (`#009260`) drives every accent, hover, focus ring and tint via `color-mix(in oklab, …)`. Change the **Brand colour** setting and the whole theme re-tints, AA-legible in both modes.
- **Light & dark modes** — respects the visitor’s system preference, with a manual sun/moon toggle that persists; a synchronous head-script prevents any flash of the wrong theme.
- **Distinctive typography** — Spectral (display serif) + Hanken Grotesk (body/UI), sourced from Bunny Fonts and **self-hosted by the theme**. No visitor request is made to a font CDN.
- **The deep-plate masthead** — a photography-free masthead carried by *type, rule and ground*: a gold brand flag → eyebrow → display title → lede → two text links, beside a sunken **catalogue column** of corpus counts in gold tabular numerals, each row linking to its authority page. The band is an authored plate in both light and dark rather than following the page surface — before v2.24 it resolved to a 1.8 % step off the page and read as empty space. Three **brand-presence** treatments — *quiet*, *balanced*, *bold* (default) — are a token switch, not a rebuild. The earlier earth-tone wash is still available as an optional treatment. A slim title strip on interior pages. No image required.
- **Records that read like records** — item metadata is rendered in named groups (Abstract · Description · Subjects · Origins & context · Rights & access · Identifiers & sources), never in database order, with subjects as chips and a sticky rail carrying citation, DOI, permanent link and licence. With [DRE Linked Data](https://github.com/AM-Digital-Research-Environment/DRE-LinkedData) installed, the permanent link is the record's persistent URI, with its Turtle / N-Triples / JSON-LD documents and the external records it is the same as (Wikidata, GND, ORCID…). Any property the theme hasn't been taught about lands in *Further details*, so nothing is ever hidden.
- **Brand assets** — the Africa Multiple lockup (with an auto-generated dark-mode variant), institutional footer marks (University of Bayreuth + the Cluster), and [Lucide](https://lucide.dev/) icons.
- **OKLCH design tokens, all the way down** — colour, *type, rhythm, spacing, layout*, radius, shadow, motion and z-index, all as CSS custom properties. One scale per decision: page geometry reads `--container-max` / `--header-height` / `--label-col`, headings read `--text-*` and `--leading-*`, and there is no parallel Sass number set.
- **Accessible — and measured** — WCAG AA text/surface pairings in both modes, always-visible focus, and `prefers-reduced-motion` support. The contrast claim is *asserted by the build*: `npm run lint:tokens` computes the ratio for every ink/surface pair in both modes from the OKLCH literals and fails on a regression.
- **Installable (PWA)** — visitors can install the site as an app (desktop *Install* / mobile *Add to Home Screen*) with a brand-mark compass icon. A quiet header button appears **only when the browser can actually install** — no auto-popup, and no service worker (the per-site manifest alone is enough in current Chrome/Edge). Light/dark `theme-color`, an Apple touch icon and favicons ship on every page; the install features toggle under *Progressive Web App* settings. See **[Installable PWA](#installable-pwa)** below and [`docs/PWA.md`](docs/PWA.md).

## Installation

Download **`DRE-theme.zip`** from the [latest release](https://github.com/AM-Digital-Research-Environment/DRE-theme/releases/latest) and unpack it into your Omeka S `themes/` directory, then select the theme for your site — see the [Omeka S manual on installing themes](https://omeka.org/s/docs/user-manual/sites/site_theme/#installing-themes). The zip already carries the compiled CSS, the self-hosted fonts and the icon set; there is nothing to build.

That asset is the theme as Omeka loads it and nothing else: no build toolchain, no test suite, no CI configuration, no Sass sources. Those live here, in the repository, under the same GPLv3 — clone it if you want to modify the theme rather than install it.

For Sass and test development you’ll need [Node.js](https://nodejs.org/) ≥ 24.15. From a clone of the repository:

```bash
npm ci
npm run build     # compile asset/sass → asset/css/style.css (compressed, autoprefixed) and the minified scripts
npm run watch     # recompile on change
```

Build toolchain: Node.js, Dart Sass, PostCSS and Autoprefixer. `npm run build:css`
compiles styles directly; `npm run watch` (or `npm start`) builds once and watches
Sass, scripts, theme metadata and browser targets. A failed compilation leaves the last
successful CSS intact, and watch mode recovers after the source is corrected.

Scripts are written in `asset/js/*.js` and served minified: `npm run build:js`
(part of `build`) runs esbuild over each one into `asset/js/dist/<name>.min.js`
with a source map, and the templates load those. Edit the sources, never
`dist/`; `npm run watch` rebuilds them on save.

### Checks

`npm run verify` runs `npm run lint:source` before it builds, so a contract violation fails the check rather than shipping; `npm run build` only compiles. Each check encodes a bug that actually reached a release:

| Script | Checks |
| --- | --- |
| `npm run lint:tokens` | Raw hex outside the palette, accent side-stripes, gradient text, px or off-scale font sizes, off-grid px page geometry — **and computed WCAG contrast** for every ink/surface pair in both modes |
| `npm run lint:ini` | `theme.ini` structure, `.info` vs `.options.info`, dead `Zend\…` types, settings declared but never read, helper registration, one version across `theme.ini`/`package.json`/`package-lock.json`/`CITATION.cff`, and the same Omeka range in `theme.ini` and `composer.json` |
| `npm run lint:templates` | `<?php`/`?>` and bracket balance, unresolved `partial()` paths, helper call sites in templates and helpers whose casing doesn't match `theme.ini` |
| `npm run lint:styles` | Stylelint (`stylelint.config.mjs`) over the Sass, correctness rules only: unknown properties, units, selectors and at-rules, invalid hex, duplicate or overridden declarations, `@import` |
| `npm run lint:js` | ESLint (`eslint.config.mjs`, the recommended rules) over the theme scripts as ES2022 browser scripts — the Safari 16.2 floor — and the tooling and tests as Node modules: undefined globals, unused variables, unreachable code, suspicious regular expressions |
| `npm run lint:php` | **Real `php -l`** over every `.php`/`.phtml`, then the theme's PHP tests |
| `npm run test:unit` | JavaScript behavior tests against the sources, then the suites that load theme scripts again against the minified `asset/js/dist/` files, plus CSS compilation, metadata/prefixing, failed-build output preservation and watch-mode recovery |
| `npm run test:browser` | Actual PHP-rendered fixtures in Chromium, Firefox and WebKit: navigation, keyboard access, no-JS fallback, shortlist exports, record sections and browse layouts |
| `npm run i18n:check` | `language/template.pot` is up to date (regenerate with `npm run i18n:extract`), and every translation is complete, keeps its msgid's printf placeholders and matches its compiled `.mo` |
| `npm run verify` | What CI's build job runs: `lint:source`, `build`, `i18n:check`, `test:unit`, `audit:deps` (`npm audit` at high, minus the written exceptions in `scripts/lib/audit-exceptions.mjs`), then a check that the committed `asset/css/style.css` and `asset/js/dist/` match the build |
| `npm test` | `test:unit`, then `test:browser` |

Run `npm run verify` before pushing. To bump the version, use `npm version <major|minor|patch>`: alongside `package.json` it updates `theme.ini`, `CITATION.cff`, the compiled CSS header and the changelog.

### PHP verification

`lint:php` uses whatever PHP it can find — a `php` on `PATH` first, then a
pulled `php:8.3-cli` Docker image. **With neither it prints how to get one and
exits 0**, so a contributor without PHP is not blocked; CI always has PHP and
runs `npm run lint:php:require` on 8.1, 8.3 and 8.5, which makes the same check
a hard gate. Production runs PHP 8.5, so a local PHP of another version will not
show 8.5-only deprecations: rely on CI's 8.5 job, or run
`DRE_PHP_RUNNER=docker DRE_PHP_IMAGE=php:8.5-cli npm run lint:php` after
`docker pull php:8.5-cli`. That
asymmetry is deliberate and documented — unlike the accidental version this repo
used to have, where `lint:ini` shelled out to `grep`, silently got nothing on
Windows, and reported every admin field as dead.

Getting a PHP, cheapest first:

```bash
winget install PHP.PHP.8.3
```

`lint:templates` is the structural net that runs even without PHP (it catches a truncated file,
unresolved partials, helper-name casing and retired integrations, not a mistyped `::`). It is a
fallback for `lint:php`, not a substitute.

**Syntax is not correctness.** A template can parse perfectly and still render
the Author under “Further details”. That half is covered by `tests/ResourceGroupsTest.php`,
asserted against `tests/fixtures/research-items-template.json`, the real property
list of the live template. The helper and template contract suites also make
every warning and deprecation fatal. CI validates discovery through Omeka S
4.3.0's and 4.2.1's real theme managers on PHP 8.5. Refresh the fixture with
`npm run fixtures:refresh` when the template changes. See
[`docs/TESTING.md`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/TESTING.md)
for the complete matrix and nightly smoke test.

### Search integration

Search and faceting are owned by the **DRE Search** Typesense module. Theme links
go directly to `/s/{slug}/dre-search`; legacy Omeka item, item-set and media
advanced-search routes return an HTTP 302 to that page. The former advanced-search
partials, JavaScript and Sass—and the no-longer-installed Faceted Browse module
override—are intentionally absent.

### Linked Data integration

[DRE Linked Data](https://github.com/AM-Digital-Research-Environment/DRE-LinkedData)
is optional. `helper/RecordLinkedData.php` looks up its `dreLinkedData($resource)`
helper the way the rail looks up DRE SEO's `dreCitation`: only when the helper
plugin manager has it, inside a `try`, logging a bounded `IntegrationWarning` on
failure. It reads `uri` and `downloads` (0.2.0+) and `sameAs` / `page` when
present (0.3.0+), and returns `[]` otherwise — and then the page is exactly what
it was without the module:

- **Item rail** — the *Permanent link* row shows the persistent URI
  (`/resource/{id}`, which 303s to the page) with a copy button, falling back to
  the page URL. Below it, *Linked data* lists the RDF documents as followable
  links with `type=` and no `download` attribute, and *Same as* lists the
  external identities (Wikidata, GND, ORCID, VIAF, Library of Congress,
  GeoNames, ROR…), labelled by register. A DOI already in its own row is not
  repeated.
- **Item-set and media pages** — a compact *Linked data* block
  (`common/record-linked-data.phtml`) with the same rows.

The page URL remains the canonical page, the shortlist's record URL and the
link in the error-report email; the URI is what the theme tells readers to cite.

### Translations

Theme strings are extracted to [`language/template.pot`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/language/template.pot) (in the repository; the release zip omits it):

```bash
npm run i18n:extract
```

The extractor reads `$translate('…')` calls and strings marked `// @translate` in templates, helpers and `config/`, and in `config/theme.ini` the value of a line placed directly under a `; @translate` comment line (an INI line cannot carry a trailing marker). Only the settings marked that way are in the template so far.

French is complete ([`language/fr.po`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/language/fr.po), terms in [`docs/GLOSSARY-FR.md`](docs/GLOSSARY-FR.md)) and used on a site whose locale is `fr`. After changing a translation, run `npm run build:mo` and commit the `.po` and the `.mo` together: Omeka loads only the `.mo`. `npm run i18n:check` fails on a string without a translation, a lost placeholder or a stale `.mo`.

To add a locale, copy the template to `<locale>.po`, translate the `msgstr` values and run `npm run build:mo`. Its `Plural-Forms` must be the ones in Omeka core's catalogue for that language, or omitted when it has no plural strings.

### Several languages

Each language is an Omeka site, paired with the others by the [Internationalisation](https://gitlab.com/Daniel-KM/Omeka-S-module-Internationalisation) module. The header (and, on small screens, the menu drawer) then offers the current page in the other languages. Give **every** site its own locale: the module leaves out a site that inherits the global one. A site grouped with `amira` is treated as AMIRA throughout, so its pages keep AMIRA's English slugs.

Omeka keeps the blocks of record pages per site, and a new site starts from the theme's defaults, without the image viewer (`mirador`) or the similar records (`dreSimilarItems`). So copy them from the first site: open **Theme → Configure resource pages** on both sites and give the new one the same blocks in the same order.

The field names on record pages come from the resource templates. The theme translates those listed in `config/field-labels.php`; a label added to a template shows in English until it is added there and to the catalogue.

## Theme settings

Theme settings are per site, so several Omeka sites can share the theme. The main menu is always the site's own Omeka navigation. The menu's section intros and page descriptions, and the pages the masthead counts link to, are AMIRA's (`config/amira-pages.php`) and apply only to the site with the slug `amira` and the sites the Internationalisation module groups with it. On any other site, such as the ICDL bibliography, the menu panels carry no intros or descriptions, and the masthead counts are plain rows that list only the corpora the site holds. That site sets its own masthead, footer description and social links below.

- **General** — *Brand colour* (single seed; default Uni-Grün `#009260`), *Research shortlist* (default on; saves records in the visitor's browser) and *Append installation title to page titles* (default off: titles read “Record · Site title”, and the home page is titled with the site title alone). *AMIRA assistant* (default off) adds a chat button for signed-in users or for everyone. The assistant itself is a separate service: the web server must pass `/chat/` to it (`compose.amira-chat.yml` in [omeka-s-docker](https://github.com/AM-Digital-Research-Environment/omeka-s-docker)), and while it cannot be reached no button appears. The *signed-in* choice hides the button only; who can reach `/chat/` is decided on the web server.
- **Contact info** — location, phone, email; show in top header and/or footer.
- **Access notices** — *Show access notices* (default on), the *access and corrections email* (default `africamultiple-digital@uni-bayreuth.de`) and the *access page slug* (default `access-contact`, the menu's Access & contact page; linked once a public page with that slug exists). Research records say under their title that AMIRA holds descriptions, not material, and the rail opens with *Access to this material*: any online copy, who to ask, and an error report. The contact comes from the record's project: its `dcterms:mediator` if set, else its team (the PIs by name, the researchers through a link to the project page), else the email. Project pages carry a standard statement. The error report is a [ContactUs](https://gitlab.com/Daniel-KM/Omeka-S-module-ContactUs) form when that module is active, and a pre-filled email otherwise. *Access notice on record pages* (empty by default, so nothing shows) adds an **Access** row with that text to *Cite this record* on every record page of the site: the ICDL bibliography sets it to “This media content is not freely available. Please contact us to request access.”
- **Header** — top-navigation depth; optional custom *Logo* (overrides the bundled Africa Multiple lockup).
- **Banner** — the masthead: *brand presence* (quiet / balanced / bold), eyebrow, title (defaults to the site title), tagline, two optional text links, the catalogue column (heading + corpus counts), an optional standing note beneath it, the optional earth-tone wash, and a toggle to show the slim strip on interior pages.
- **Footer** — under *Sites → [site] → Theme → Edit theme settings*, set a shorter *Footer title* or keep the site title. A blank *Footer site description* uses the Cluster description on AMIRA and its translations and displays nothing elsewhere.
  - **Links** — AMIRA and its translations offer Research items, Projects, Publications and Access and contact under *Explore*. Other sites start without a menu. To replace the list, enter one line per link in *Footer links*, such as `About | about` for a page on this site or `Partner | https://example.org` for an external link. Page slugs follow the site's address, including a dedicated hostname. Use the labels in the site's language and check that the pages are public. Change *Footer links heading* or untick *Show footer links* to hide the whole menu.
  - **Logos** — add a *Partner logo* and *Partner name* (used as alternative text), optionally linking to the *Partner website*. Untick *Show institutional marks* to remove the Bayreuth and Africa Multiple logos. The globe above the logos can be switched off independently.
- **Social media** — Facebook, X/Twitter, LinkedIn, Instagram, YouTube, Mastodon. The Cluster's Facebook, Instagram and YouTube show by default; any setting entered here overrides its default. Untick *Show the Cluster's accounts* (default on) on a site that should show only the URLs it sets, or none.
- **Footer bottom** — copyright, terms and privacy links.
- **Media** — decorative borders. (*Media caption in viewer* was removed in v2.21.0: nothing read it, and Mirador supplies its own caption chrome.)
- **Resource tags** — show tags by resource type and/or class.
- **Browse** — layout (grid / list / toggle) and body-property truncation.
- **Progressive Web App** — enable/disable the installable app (default on) and an optional short *installed app name* (the label under the home-screen icon).

## Installable PWA

With the **Progressive Web App** setting enabled (the default), the site becomes installable — desktop browsers offer *Install*, mobile browsers *Add to Home Screen* — using the official Africa Multiple compass mark on white.

- **Quiet, browser-gated button.** A small install button sits in the header, hidden by default. `asset/js/pwa-install.js` reveals it **only** when the browser fires `beforeinstallprompt` (Chrome/Edge/Android), or on iOS Safari (where the button opens a *Share → Add to Home Screen* hint). There is **no auto-popup** — the browser’s own mini-infobar is suppressed.
- **Per-site manifest, minted at runtime.** The manifest (name, start URL/scope/id from the site base, `theme_color`/`background_color` from the surface tokens, icons, Browse/Search shortcuts, locale) is built in PHP as a JSON island in `<head>`, then attached by the script as a **same-origin `blob:` URL** with all URLs absolutised first. A theme can’t register an Omeka route to serve a real `.webmanifest`, a static file can’t carry per-site values, and a `data:` manifest has an opaque origin Chrome would reject — so a runtime blob is the correct approach.
- **No service worker — on purpose.** Omeka serves theme assets from `/themes/<theme>/asset/`, which is **not** a parent of the site path `/s/<slug>/`, so a service worker shipped by the theme could only claim a useless narrow scope (broadening it needs a `Service-Worker-Allowed` response header, i.e. server config the theme doesn’t control). Chrome/Edge dropped the service-worker requirement for installability, so **the manifest alone makes the site installable.** Full rationale in [`docs/PWA.md`](docs/PWA.md).
- **Regenerate the icons** after changing the brand mark or palette:

  ```bash
  npm run build:icons   # scripts/gen-pwa-icons.mjs → asset/img/pwa/*.png
  ```

## Design system

The visual language — palette, typography, layout, depth, shapes, components and guardrails — is documented in the canonical **[`DESIGN.md`](DESIGN.md)** format, with machine-readable tokens in its frontmatter and a renderable Impeccable sidecar at `.impeccable/design.json`. Durable audience, purpose and operating constraints live separately in **[`PRODUCT.md`](PRODUCT.md)**.

The theme’s design tokens are the shared API for **DRE Search** and **DRE Visualizations**. Their mode, JavaScript, fallback, data-colour, stacking and coordinated-release rules live in **[`docs/DESIGN-INTEGRATION.md`](docs/DESIGN-INTEGRATION.md)**. The PHP and DOM names the theme shares with DRE Search, DRE Visualizations, DRE SEO and DRE Linked Data (view helpers, the corpus-counts service, the search route and facets, the search bar's custom properties, page events and JavaScript globals) are listed, with what happens when each is absent, in **[`docs/INTEGRATION-CONTRACT.md`](docs/INTEGRATION-CONTRACT.md)**, and checked against the module checkouts by `npm run check:contract`. The phased Impeccable 4.1.2 audit, representative live routes and safe browser-local CSS/JavaScript experiment protocol are documented in **[`docs/history/IMPECCABLE-ROADMAP.md`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/history/IMPECCABLE-ROADMAP.md)**.

For design work without a local Omeka database, use the editable, sanitized **[`tests/fixtures/design-system/`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/tests/fixtures/design-system/README.md)** catalogue first. The grouped read-only production tests, explicit deployed-version guard, and disposable CSS-injection workflow are documented in **[`docs/TESTING.md`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/TESTING.md)**.

**Upgrading to v2.22** — the token layer grew beyond colour (type, rhythm and layout families) and a handful of tokens were retired or renamed. Only one rename affects the modules: `--dre-hl-bg` → `--highlight-bg`, shipped with a deprecated compatibility alias and already updated in DRE Search. The full register, with impact and mitigation per change, is in [`docs/history/AUDIT.md` §4](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/history/AUDIT.md#4-breaking-change-register-for-dre-search--dre-visualizations).

## Credits

Theme by Frédérick Madore for the Africa Multiple Cluster of Excellence.

This theme began in 2026 as a fork of the **Lively** theme by the Omeka Team ([omeka-s-themes/lively](https://github.com/omeka-s-themes/lively)), whose GPLv3 licence it keeps, and to whom it owes its starting point. It has since been rebuilt top to bottom — palette and the single-seed colour engine, typography, spacing and layout tokens, every component, both colour schemes, the build pipeline and the test suite — and the last of the inherited stock-theme furniture was retired in v2.22 (see [`docs/history/AUDIT.md`](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/history/AUDIT.md) §B7). It is now developed, versioned and released independently, and is not affiliated with or supported by the Omeka Team.

## License

Distributed under the **GNU General Public License v3** (GPLv3) — see [`LICENSE`](LICENSE). The Omeka name is a registered trademark of the Corporation for Digital Scholarship.
