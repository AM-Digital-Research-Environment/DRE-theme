# Testing

The theme uses three layers of checks. Production availability is deliberately
not a pull-request prerequisite: deterministic checks gate changes, while the
deployed site is monitored separately.

## Local and pull-request checks

```bash
npm ci
npx playwright install chromium firefox webkit   # once; on Linux add --with-deps
npm run verify         # exactly what CI's build job runs
npm run test:browser   # or `npm test` for test:unit + test:browser
```

`npm run verify` runs, in order:

1. `npm run lint:source` — the design-token, theme.ini, template,
   module-contract (`lint:contract`, the theme's half: see below),
   JavaScript (ESLint), Sass correctness (Stylelint) and PHP checks;
2. `npm run build` — the Sass build, the script minification (`build:js`), the
   translations (`build:mo`),
   then the compiled-CSS integrity check (`lint:css`). It only compiles, so a
   failing lint never leaves the committed output half rebuilt;
   `npm run watch` (`npm start`) rebuilds both outputs on every save;
3. `npm run i18n:check` — `language/template.pot` matches the templates, and
   every translation in `language/*.po` uses exactly its msgid's printf
   placeholders (in any order): one with an extra placeholder makes PHP 8's
   `sprintf()` throw on the page that prints it. Each catalogue must also be
   complete and match its committed `.mo`, and French must keep core's plural
   rule and French spacing (`scripts/lib/po.mjs`);
4. `npm run test:unit` — the `node:test` suites in `tests/js/`, then
   (`scripts/test-dist.mjs`, with `tests/dist.env`) again on the minified
   files in `asset/js/dist/` that the templates load, for the suites that
   import `tests/support/theme-script.mjs`, the only ones minification can
   affect. They include the build tests (metadata header, prefixing,
   failed-compilation output preservation, watch-mode recovery) and negative
   tests proving each custom lint fails on a seeded violation;
5. `npm run audit:deps` — `npm audit` at high and critical, minus the
   exceptions in `scripts/lib/audit-exceptions.mjs`, each of which must say
   why the advisory cannot be fixed or reached. An exception npm can now fix
   in range, or that no longer appears, fails too, so the list retires itself;
6. `scripts/check-stale-css.mjs` — the committed `asset/css/style.css` and
   `asset/js/dist/` are what the build produces. In CI's clean checkout any
   difference fails. Locally, a difference that comes with uncommitted changes
   to that output's inputs (Sass, `theme.ini`, `package.json`; script sources,
   `scripts/build-js.mjs`, the lockfile) is only a reminder to commit the
   rebuilt output with them.

### The module contract

`npm run check:contract` (`scripts/check-integration-contract.mjs`) checks the
PHP and DOM names the theme shares with DRE Search, DRE Visualizations, DRE SEO
and DRE Linked Data, listed in `scripts/lib/integration-contract.mjs` and
explained in [`INTEGRATION-CONTRACT.md`](INTEGRATION-CONTRACT.md): each view
helper registered under its exact name, the `CorpusCounts` service and its
method, keys and metric order, the search route, profile and facet, every
`--dre-search-bar-*` property the theme sets read by DRE Search, the page
events, the members the modules call on `window.DRETokens` and
`window.DREUtils`, and the two identity tables byte-identical. It reads the
module checkouts beside this repository (`scripts/lib/siblings.mjs`); a
missing one is reported as `MISSING` and skipped, which fails under `CI=true`.
CI runs it in the `module-integration` job and in the weekly `Contract drift`
workflow, both against the modules' default branches. `npm run verify` runs
only the theme's half (`lint:contract`, `--theme-only`): the theme still reads
what the list says, sets exactly the listed properties, and the document names
every entry. `tests/js/integration-contract.test.mjs` proves each kind of
check fails on a seeded drift.

### PHP

`npm run lint:php` (part of `lint:source`) runs `php -l` over every template, helper
and test, then the dependency-free PHP behavior suites. It uses a `php` on
`PATH` if there is one, otherwise a pulled Docker image (`php:8.3-cli`, or
`DRE_PHP_IMAGE`), and skips with a loud warning and instructions when it finds
neither: `npm run verify` is then green with no PHP checked. The suites need
the `mbstring` and `intl` extensions; a PHP without them is named up front,
and only the syntax pass runs. Under `CI=true`, and with
`npm run lint:php:require`, a missing PHP or extension is a failure instead.

`npm run lint:phpstan` runs CI's PHPStan gate on `helper/` locally. It is
opt-in: set `OMEKA_PATH` to an unpacked Omeka S release and `PHPSTAN` to a
`phpstan.phar` (or have `phpstan` on `PATH`), both outside the repository.
The PHP runner installs an error handler before every behavior suite, so
warnings and deprecations fail the job instead of merely printing to the log.

CI exercises PHP 8.1 (the floor of Omeka S 4.2.1; 4.3.0 needs 8.2), 8.3, and 8.5 — the
production runtime (8.5.10). A local PHP of another version does not report
8.5-only deprecations; CI's 8.5 job does, or check locally with Docker:

```sh
docker pull php:8.5-cli
DRE_PHP_RUNNER=docker DRE_PHP_IMAGE=php:8.5-cli npm run lint:php
```

A separate CI job runs twice: on the official Omeka S release named by
`OMEKA_S_VERSION` in `.github/workflows/ci.yml` (currently 4.3.0, as in
production), and on `OMEKA_S_FLOOR_VERSION` (4.2.1), the oldest that
`omeka_version_constraint` admits. It downloads the release, verifies its
SHA-256, copies this checkout into its `themes/dre` directory, and asks Omeka's
real theme manager to parse and activate the theme. This catches invalid
configuration, framework loading problems and an incorrect Omeka version
constraint without bundling Omeka/Laminas dependencies inside the theme. The
nightly smoke workflow warns when Omeka publishes a newer release.

Release validation reuses CI at the resolved tag SHA. Packaging waits for all
jobs, archives that same SHA, and separately validates the installed archive.

## Local browser regressions

`test:browser` uses `playwright.local.config.mjs`: it renders actual PHP
partials and loads the theme's checked-in CSS and scripts against a routed
fixture origin, so PHP must be on `PATH`. No production server or database is
needed. In Chromium, Firefox and WebKit it covers narrow/wide layouts, both
themes, reduced motion, navigation without JavaScript, partial script failures,
nested menus, keyboard disclosures and focus restoration, search submission,
enlarged text/forced colors, shortlist persistence and exports, record anchors,
the browse grid's fallback and Masonry behavior, and scoped axe accessibility
checks. On Windows, `DRE_BROWSER_CHANNEL=msedge` can select an installed Edge
for the Chromium project. `test-results/local/` contains failure traces and the
representative desktop/mobile screenshots.

### The theme with its modules

`tests/local/modules.spec.mjs` mounts the modules' built front-ends inside the
PHP-rendered theme header, with the theme's real stylesheet, token bridge and
toggle, and stubs each module's network. It needs the two module repositories
checked out next to this one: `../DRESearch` built with `npm run build`, and
`../DREVisualizations`, whose bundles are committed. Without them every test in
the file is skipped with the command that would enable it. CI's
`module-integration` job lays the repositories out that way, using each
module's default branch (DRE Search under the older folder name `DRE-Search`,
which `scripts/lib/siblings.mjs` accepts as a fallback), and also checks out
DRE SEO and DRE Linked Data for `npm run check:contract`.

- **DRE Search:**
  - a titled block's heading outline (one `h1`, inner headings under the block
    title);
  - no horizontal scroll at 320, 390 and 1280px;
  - the theme toggle reaching its cards;
  - axe in both modes;
  - `--field-border` and a focus outline on its fields;
  - autocomplete, a facet, the empty state and **Try again**;
  - print, where content chips survive the theme's hide-every-button rule
    through `data-print`;
  - the header bar (`dreSearchBar`'s markup, from
    `tests/support/header-fixture.php --dre-search-bar`): the desktop field
    fills its tier with suggestions spanning it, and the mobile field drops
    below the header row inside 12px gutters with its suggestions below it,
    laid out by the `--dre-search-bar-*` properties alone.
- **DRE Visualizations:** a record dashboard's outline and overflow, ECharts
  repainting after the theme toggle, axe in both modes, a visible focus outline
  on every module control in forced-colors mode under the theme stylesheet, and
  the per-chart data table.

PHP tests cover rendered block/citation output, every page template the
theme overrides (`tests/TemplateRenderTest.php` renders item and item-set
browse, the item-set, media and site-page list pages, the hierarchy page, the
footer and the contact bar; `tests/IntegrationShapesTest.php` the item page and
its linked resources; `tests/TemplateFixesTest.php` the two search pages), bounded endpoint queries,
manifest failures, hierarchy batching, cycles and private sets, site-scoped
statistics and outages, brand contrast, compound relationship selections and
optional viewer fallbacks. JavaScript tests cover history/pager
synchronization, layout lifecycle, PWA prompt consumption, submenu Escape,
linked filtering and theme adapters.

## Relationship integration test

To exercise the real Omeka query builder, unpack an official Omeka S
release (4.2.1 or later) including its vendor libraries, enable PHP's `pdo_sqlite` and `mbstring`
extensions, and run:

```sh
OMEKA_PATH=/path/to/omeka-s php tests/integration/connections.php
```

In PowerShell, set `$env:OMEKA_PATH` before running `php`. The integration test
creates an in-memory SQLite database. It checks distinct counts/pagination,
compound template-property filters, item/media relations, literal title search,
visibility and site restrictions. It does not use a live Omeka database.

## Dependencies

The direct Node/Sass/PostCSS build replaced Gulp and its vulnerable `braces`
dependency chain. Dependabot proposes npm updates weekly (as one group, each
release at least five days old) and GitHub Actions updates weekly (as one
group); every update still has to pass the build, tests and audit gate.
`composer.json` is not watched: it only mirrors `theme.ini`'s Omeka constraint,
and `npm run lint:ini` keeps the two identical.


## Production smoke test

`.github/workflows/live-smoke.yml` runs nightly and can also be dispatched
manually. `tests/browser/surfaces.mjs` is the machine-readable route, owner,
selector, state, and smoke-sample inventory. The Playwright suite is split into
`core`, `search`, `visualizations`, and `integration` files so a failure points
at the right repository boundary, plus `canonical-integrations`, which opens
the canonical DRE Search, item and research-gateway routes and checks that
each module mounts there; `npm run test:live` still runs them as one bounded
suite.

Every page context imports `read-only-test.mjs`, which aborts and fails the test
on any request that could mutate production. `GET`, `HEAD`, and `OPTIONS` are
allowed. DRESearch requires `POST` for retrieval, so only its exact same-origin
public query routes (`search`, `suggest`, `suggest-all`, `search-all`, `union`,
and `map`) are allowed, only with an anonymous JSON request. Admin, Omeka API,
export, authenticated, cross-origin, and path-prefix lookalike requests remain
blocked. This allowlist reflects the module's `SearchController`: these actions
validate input, rate-limit, and proxy read queries; indexing and maintenance use
separate admin/event paths.

After each test the suite attaches `production-request-safety.json`, including
any allowed query-shaped POST, and `dre-asset-versions.json` with the loaded
DRE-theme, DRESearch, DRE-Visualizations, and Mirador asset URLs and query-string
versions. The suite checks:

- one page-level `<h1>` (embedded application headings are tracked separately);
- browser console/page errors and failed first-party document/script/style requests;
- the legacy advanced-search redirect;
- mobile drawer state and horizontal overflow;
- lazy-loaded visualization canvases.
- the canonical DRESearch surface at `/amira/dre-search`;
- the Mirador workspace and digitized canvas at `/amira/item/32328`;
- the research gateway's links to research sections, projects, and items;
- duplicate IDs on those three integration routes.

List the selected production checks without opening the site:

```bash
npx playwright test --list
```

Run it locally after installing Chromium:

```bash
npx playwright install chromium
LIVE_BASE_URL=https://data.africamultiple.uni-bayreuth.de npm run test:live
```

Failure traces and screenshots go to `test-results/live/`, so a live run never
wipes the local suite's `test-results/local/`. The published visualization
snapshot alone (`current.json` and its required datasets) can be checked with
`npx playwright test tests/browser/visualizations.spec.mjs -g snapshot`.

### Lighthouse

The same workflow's `lighthouse` job runs `npm run audit:lighthouse` once per
form factor (mobile, desktop) over every `smoke: true` surface, the API-resolved
media record included. Each surface gets three runs and the one with the median
performance score is kept: its HTML report goes to the
`lighthouse-<form factor>-<run id>` artifact, next to a `summary.json`.

Thresholds live in `scripts/lib/lighthouse-report.mjs` and are **warn first**:
a new threshold starts as `warn` and becomes `error` only once production has
passed it for a while. Today only accessibility (≥ 95) and SEO (≥ 90) fail the
job. The performance score (≥ 80), best practices (≥ 90), LCP and total
blocking time only annotate, because they swing between runs on a shared runner
and partly depend on nginx cache headers, which no repository here controls.
Layout shift (CLS ≤ 0.1) annotates too. DRE Search's footer jump on
`/amira/dre-search` is fixed in production (1.32.1). The desktop shift of
about 0.157 that most nights reported on a different page each time, with
`main#site-main` moving, was the header's brand lockup: the global
`img { height: auto }` rule left its box 0×0 until the file arrived, so it
pushed the search bar 219px right and the menu row 4px down (found from the
`<surface>-run<n>-shifts.json` evidence, fixed in 2.58.0, guarded by "the
lockup reserves its box" in `tests/local/header.spec.mjs`). Every run over the
threshold still leaves those files (each shift's moved nodes with their rect
before and after) and the screenshots either side of its largest shift in the
artifact, and the log prints the largest shifts. Make CLS an `error` once a
week of nights on the fixed release is clean (#45); watch the media record,
which has also reached 0.2.

A surface marked `indexable: false` in `surfaces.mjs` (the media record and
the federated search, both `noindex` by design) is not held to the SEO score. On
any other surface an accidental `noindex` costs about a third of the SEO score,
so the SEO threshold catches it.

A page score mixes the theme with module blocks, so the job summary is grouped
by owner: each owner listed in `surfaces.mjs` gets the findings on the surfaces
it owns, plus the JS, CSS and total bytes its own directory
(`/themes/…`, `/modules/<Name>/`) served on each of them. That weight table is
the baseline for any later per-module bundle budget.

Lighthouse cannot route requests through `read-only-test.mjs`. It loads each
page as an anonymous visitor with a cold cache, so it can do only what any
visitor's browser does; it signs in to nothing and sends no form.

Run it locally (about 25 s per run on a laptop, and slower machines score lower
because Lighthouse's CPU throttling multiplies the host's own speed):

```bash
LIGHTHOUSE_RUNS=1 LIGHTHOUSE_SURFACES=home,item-record npm run audit:lighthouse -- --form-factor=mobile
```

Reports go to the Git-ignored `test-results/lighthouse/`.

### Acceptance audit

`npm run audit:surfaces`, a heavier read-only script, is run by hand, not by
CI. It uses the same production-request guard and writes a JSON report to the
Git-ignored `artifacts/roadmap-acceptance/`: the main routes at 390px with
axe-core (WCAG 2.1 AA), map-control sizes, overflow and timing samples. The
routes are the home, research and search surfaces and every visualization page
in `tests/browser/surfaces.mjs`; `AUDIT_ROUTES=home,networks` (surface ids)
narrows them.

Append `-- --local-assets` to serve sibling checkouts' builds (`../DRESearch`,
`../DREVisualizations`, this theme's CSS) in place of the deployed assets,
inside that browser only.

A second script, `audit:roadmap`, walked the DRE Search page's old controls and
broke when DRE Search 1.28.1 removed them; it was retired in 2.52.0, with the
browser-local visual experiments (`test:visual:experiment`), whose header touch
targets `tests/local/header.spec.mjs` now measures as rendered.

The scheduled job is intentionally separate from pull-request CI because a
deployment, network or production-data issue should not make a source change
flaky.

## Design validation without a local Omeka instance

The absence of a representative local Omeka database does not make production
the development environment. Design work uses four distinct layers:

1. deterministic source, PHP, template, token and unit checks;
2. static component fixtures for source-mapped visual work;
3. browser-local CSS or JavaScript injection against anonymous production pages;
4. read-only production smoke tests after deployment.

An injected experiment exists only inside one Playwright browser context. It
must use a dedicated configuration, assert the deployed theme/module asset
versions, and use the shared production-request guard. The narrow DRESearch
query allowlist is the only exception to inherently safe HTTP methods.
Injected JavaScript is limited to disposable visual-state setup and interaction
prototypes; it must not submit forms, call write APIs, visit authenticated admin
routes or transmit production data.

The nightly smoke suite remains free of visual experiments. Dynamic production
screenshots are evidence rather than pull-request gates because content sync,
map tiles, deployment timing and generated datasets can change independently of
this repository.

### Editable component catalogue

The sanitized catalogue at `tests/fixtures/design-system/index.html` renders
representative theme markup and neutral DRESearch/DRE-Visualizations state
shells against the checked-in theme CSS. It is the preferred source-mapped
target for Impeccable `live` and comp-first work.

Serve the repository locally, then open the fixture in a browser:

```sh
python -m http.server 4173      # or: python3 -m http.server 4173
```

```text
http://localhost:4173/tests/fixtures/design-system/
```

The catalogue contains invented content and makes no API or analytics request.
Its README records the production templates that each structure represents and
the deliberate refresh policy.

### Reporting findings

Use `.github/ISSUE_TEMPLATE/design-audit-finding.yml` for Phase 2 and later
findings. It requires route, owner, loaded versions, viewport, mode, component
state, evidence, priority, user impact, one proposed Impeccable command or
engineering action, and acceptance checks. Each issue records one primary user
problem; systemic duplicates should link to one shared cause.

The complete surface matrix, example Playwright experiment configuration,
Impeccable command sequence and cross-repository release gates are in
[`history/IMPECCABLE-ROADMAP.md`](history/IMPECCABLE-ROADMAP.md). The shared token and module
contract is in [`DESIGN-INTEGRATION.md`](DESIGN-INTEGRATION.md), the PHP and DOM
names in [`INTEGRATION-CONTRACT.md`](INTEGRATION-CONTRACT.md).
