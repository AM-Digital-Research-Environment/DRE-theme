# Changelog

All notable changes to the DRE theme are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the theme uses
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Release workflow: add entries under **[Unreleased]** as you work. `npm version
<major|minor|patch>` moves them into a dated section for the new version, and
the release workflow uses that section as the notes of any GitHub release it has
to create.

## [Unreleased]

### Fixed

- **The access panel no longer names a country or town as the keeper of the material.** Records whose current location is a place read "Not Germany: it keeps the material but does not handle access requests".
- **Scrolling no longer stops at the linked records or the image viewer.** The mouse wheel did nothing over either. Over an image it now scrolls the page, and zooms with Ctrl or Cmd held or in full screen, as on the maps.
- **Tab moves on from the last link of the phone menu.** It stuck there on sites with more than one language.
- **The installed app opens on the site's home page.** It started at an address ending in a slash (`/amira/`), which Omeka answers with "not found".
- **The home page's search field has its full height on phones,** 48 pixels instead of 24.
- **A record saved in one language is saved in the other.** The French page offered to save it again and the list then held it twice.
- **Small corrections.** A label beside a logo lines up with the name; the citation panel stays in place only in windows tall enough to show all of it; a card's picture and title are one stop for the keyboard and one link for a screen reader, not two.

## [2.72.0] - 2026-12-29

### Changed

- **Each site can tailor its footer.** The new layout groups the logos under an optional globe and adds a menu beside the site description. AMIRA and its translations get four starting links. Other sites start without the AMIRA description or menu. Editors can set a shorter title, choose the menu heading and links, and add a linked partner logo alongside or instead of the institutional marks.

## [2.71.0] - 2026-12-28

### Changed

- **The French catalogue covers every theme setting.** All admin-visible labels, help texts, options, group titles and resource-page region names in `config/theme.ini` are marked for extraction and translated in `language/fr.po`, and `docs/GLOSSARY-FR.md` records that Omeka loads the theme catalogue on site-scoped admin pages as well as public pages.
- **The release package omits unminified script sources and build-only files.** `asset/js/*.js` (keeping `asset/js/masonry.pkgd.min.js` and `asset/js/dist/*.min.js.map`), `asset/css/dre-tokens-fallback.{css,json}` and `config/field-labels.php` are excluded from `DRE-theme.zip`.

### Fixed

- **Theme-setting link fields reject unsafe URL schemes.** `contact_info_location_link` now uses `Laminas\Form\Element\Url`, and all eleven theme-setting link fields plus `ValueReader::entry()` URI values go through `ValueReader::safeHref()` before rendering `href`.
- **Mobile drawer submenu slides honour `prefers-reduced-motion: reduce`.** Stepping back in the drawer also no longer leaves a stray `.expanded` class on `#menu-backer`.
- **Asset blocks no longer duplicate captions or speak filenames as `alt` text.** Unlabelled asset images emit `alt=""`, matching `media-list.phtml`.
- **Record metadata, hierarchy counts and access labels:** `common/resource-values.phtml` inherits the global `property_label_information` setting via `fallbackSetting()`; `common/hierarchy-tree.phtml` shows `(0 items)` when counts are enabled; `LinkedConnections::relationshipFilters()` translates each label once; and `common/record-access.phtml` formats custom contact labels through `TranslateFormat` for French colon spacing.

## [2.70.0] - 2026-12-23

### Added

- **The live tests cover the French site**: its home page and a record, their language, headings and field names, and that a French record shows the blocks of the English one.
- **The integration contract lists DRE Site URLs**, which DRE SEO and DRE Linked Data call, and the `lr_page` and `lr_property` parameters DRE SEO reads. The check covers the three other templates that trigger the page events DRE SEO listens to.

### Changed

- **An annotation closes on a click outside it.** It stayed open over the text until its own button was pressed again.
- *Clear filters* on the Linked resources block is now **Clear all filters**, as in DRE Search and DRE Visualizations.
- **The release checks also stop on an unexpected folder** in the package, and CI on a translation that was edited but not compiled.
- **The deployment guide describes the visualisation snapshot as it works now**: ordinary edits refresh it by themselves, and only making something private withdraws it. The README says how to give a translated site the record-page blocks of the first one.

### Fixed

- **Field names on French records are in French.** Labels set in a resource template (*Parent project*, *Place of Origin*, *Photographer*) stayed in English, as did the relationship names in Linked resources. In French, an editor is now *Responsable d’édition* and a publisher *Éditeur*.
- **Keyboard focus shows on the green masthead.** Its outline was the page's green on green; it now takes the masthead's own ink. The search field there keeps its own outline and spacing.
- **Keyboard focus shows on the Linked resources filters and the bookmark of a card**, which had an outline without a colour.
- **The focus halo follows the light and dark toggle.** It kept the light colours when a visitor chose dark on a light system, and the reverse.
- **Mirador's toolbar buttons highlight under the pointer again.** A rule written against the theme's old global button style removed it.

### Removed

- `DRETokens.cssValue()`, which nothing used.

## [2.69.0] - 2026-12-22

### Changed

- **Tested on Omeka S 4.3.0.** CI runs the theme manager check, PHPStan and the relationship queries on 4.3.0, which production runs, and on 4.2.1, still the oldest version the theme accepts. The release package is checked on 4.3.0.

### Fixed

- **The sort menu no longer offers "Custom (id)".** Omeka S 4.3 sorts public item lists by record ID unless the site says otherwise, and its label for that sort reached visitors. It now reads "Date added". The item-set list, where it was the only option, offers "Default order" (the order set in the site's admin), the title and the date added.
- **A reCAPTCHA v2 checkbox always appears.** Its loader is marked `async`, so it could run before the script it calls, which the theme defers, and leave the form without the checkbox and impossible to submit. It now keeps its place.
- **A value whose annotation holds nothing the visitor may see shows no annotation button**, as in Omeka S 4.3. It used to open an empty popover.
- **The "add" button of the advanced search form is not covered by the first field on Omeka S 4.3**, whose stylesheet moved it into a corner too small for the theme's button. Only sites without DRE Search show that form.
- **The live-site smoke tests follow AMIRA to its address.** The site is served at `/amira` and redirects `/s/amira`; two tests still expected the old path. The path is now in one place (`AMIRA_BASE` in `scripts/lib/amira-pages.mjs`).
- **A media without a title is no longer headed by a web address.** Omeka falls back to the source, so most of AMIRA's media pages, lists and breadcrumbs showed a long URL. They now show the media's alt text, or its item's title with the media's number when there are several. Video players get the same name, which a screen reader announces.
- **A card headed by a linked property shows the linked record's title**, not its URL, when a site's browse heading or description setting names such a property.
- **A long title no longer pushes a phone's page sideways.**
- **The print styles apply.** The stylesheet was linked for screens only, so a printed record or PDF kept the menu, buttons and dark colours. A record now prints as designed: linked records in full, browse cards one under the other, long abstracts across pages, and each outside address once.
- **The menu on touch screens.** On a wide touch screen, a tap on a menu's arrow opened its panel and closed it again. In the phone menu, a tap between two links could slide the whole menu out of sight, and *All sections* put focus on the first entry instead of the one the reader came from.
- **The header hides again after a click on one of its buttons.** Switching between light and dark kept it on screen for the rest of the page.
- **Linked resources and screen readers.** After a filter, only the result is announced, not the *Clear filters* link beside it, and it no longer shows twice on the page. *Try again* keeps keyboard focus instead of dropping it to the top of the page.
- **The research shortlist keeps the citation style you chose.** Opening a saved record again replaced its citation with the page's default style.
- **High contrast (forced colours).** The menu button's bars, the current menu entry and the active linked-records filter could not be made out in Windows high contrast. They now use the system's own colours.
- **Sorting on a phone.** The two sort lists were too narrow to read what was chosen. They now have room for it, with the button below them.
- **Number, date and duration fields** follow the installed Numeric Data Types module again. The theme's older copies of its three templates turned away the decimals that version 1.14 and later accept, and are removed.
- **Contact bar.** Placing contact details above the header without entering any no longer leaves an empty strip there.
- **Core's advanced search** (shown when DRE Search is not installed) lays each condition out in a row again on Omeka S 4.3, instead of stacking its lists and field.
- **The image viewer adds no second main heading.** Mirador brings a hidden level-one heading of its own; it is now announced under the record's title.
- **The pager stays inside the text column on a phone.**

## [2.68.0] - 2026-12-22

### Added

- **A place for the AMIRA assistant.** The new *AMIRA assistant* setting (General, off by default) shows its chat button to signed-in users or to everyone. The theme only loads the script the web server provides at `/chat/`; while that is unavailable, nothing appears. Where the button is present, *Back to top* sits above it.

## [2.67.1] - 2026-12-22

### Fixed

- **The home masthead of a translated site.** It counts the records of `amira`, for every site in its language group: the figures were counted on the translated site itself, and read zero while it was private. The rows link to the translated site's own pages.
- **A site with no home page chosen has its masthead.** Omeka then opens the first page of the menu; the theme did not take that page for the home page, and showed it the narrow strip without the figures.

## [2.67.0] - 2026-12-22

### Added

- **French interface.** On a site whose locale is `fr`, everything the theme prints is in French (`language/fr.po` and its compiled `fr.mo`, 309 strings; terms in `docs/GLOSSARY-FR.md`). `theme.ini` now declares `has_translations`, without which Omeka loads no theme catalogue.
- **A language switcher**, in the header from 768px and in the menu drawer below it. It offers the current page in the other languages of a site the Internationalisation module groups with others, and keeps the search and filters in the address. A page without a translation, and an error page, lead to the other site's home page. Without that module, or on a site with no translation, nothing is added to the page.

### Changed

- **A translation of AMIRA is AMIRA.** The menu copy, the masthead's linked counts, the *Research items* search links and the name in the access texts were tied to the slug `amira`. They now also apply to a site in its language group.
- `npm run i18n:check` also fails on an untranslated or outdated string, a stale `.mo`, a plural rule other than core's, or French spacing errors; `npm run check:contract` fails when a module translates a shared string differently.

## [2.66.0] - 2026-12-21

### Fixed

- **A site at the root of its own host has a home page.** DRE Site URLs can serve a site at the root of a host, where the site's path is `/`. `IsHomePage` read the empty path that leaves as "unknown" and answered "not home", so such a site never showed its home masthead, and the page-title block never stood down there. The root path now counts as the site's path, and its home page is `/page/<slug>`. The masthead's catalogue rows lost their links on such a site for the same reason (`SiteChrome` gave an empty `siteBase`, which the banner read as "no site"); they now link to `/page/…`. Sites under `/s/<slug>` are unaffected.

## [2.65.0] - 2026-12-18

### Added

- **A value linked to a Wikidata entity shows the Wikidata mark.** Any URI value whose link is a Wikidata item (`http://www.wikidata.org/entity/Q…` or `https://www.wikidata.org/wiki/Q…`) — an author, editor, journal, publisher, place of publication or language reconciled to Wikidata, labelled with the record's own text, as in the ICDL bibliography — now carries the Wikidata barcode before its link, on every site. Since its label no longer says where the link leads, the mark is an image named "Wikidata entity" (translatable), with the same words as a tooltip. Wikidata identifiers keep their single decorative mark.

### Changed

- **Language and audience come after a record's citation details.** In *Origins & context* they sat between the type and "Is Part Of", splitting the description of where a work appeared; they now follow the container, publisher, place, dates and volume, issue and pages, before the related records.

## [2.64.1] - 2026-12-15

### Fixed

- **The live-site smoke test no longer fails on the site's Matomo tracker.** Since Matomo was enabled on 14 December, every page sends a page-view hit to `/analytics/matomo.php`; the read-only guard blocked it as a potential write, and the blocked beacon failed each page's no-console-errors check. The guard now answers same-origin `matomo.php`/`piwik.php` requests with an empty 204, so nothing reaches production and smoke runs no longer count as visits.

## [2.64.0] - 2026-12-11

### Added

- **Per-site customisation settings for sub-sites:**
  - *Access contact name* (`access_contact_label`, Access notices): names the team or office answering the fallback email and error-report prompts (e.g. “the ICDL team”) instead of always naming the Digital Research Environment (DRE).
  - *Banner search placeholder* (`banner_search_placeholder`, Banner): overrides the placeholder inside the home masthead's narrow-screen search field.
  - *Show institutional marks* (`footer_show_institutions`, Footer): lets partner sub-sites hide the University of Bayreuth and Africa Multiple marks in the footer (on by default when unsaved).

### Fixed

- **Record and project access notices name the current site instead of hard-coding AMIRA.** On non-AMIRA sites, access prose and mail subjects carry the site's title, while AMIRA keeps its existing phrasing unchanged.
- **Held-copy contact links prefer the current site** when the person belongs to it before falling back to the first public site, and `heldCopyStatement()` prefers a descriptive `dcterms:accessRights` literal over generic labels (“Open access”, “Public”, …) when multiple values are present.
- **`CollectionStats` no longer logs hourly `api-counts empty` warnings on non-AMIRA sites** that do not carry AMIRA's hard-coded templates and item sets.
- **`ProjectCollections` scopes its API queries to the current site (`site_id`)** and falls back to core item browse on non-AMIRA sites instead of linking to AMIRA's `research_items` search profile.

## [2.63.0] - 2026-12-11

### Added

- **An access card for records a site holds a copy of but does not publish.** The new *Access card on records with an access statement* setting (Access notices) gives "Access to this material" to any record that links to no project but carries `dcterms:accessRights`. The card lists the record's online copies, then the statement, then *Who to ask*, the person named by the new *Access contact (person item id)* setting, linked to their record on a public site with their staff page. The DRE mailbox follows as the fallback. Its request and correction emails carry the site's name rather than "[AMIRA]". The card is meant for the ICDL bibliography, where 1,267 records had a publisher PDF on the old site that is not copied. It is off by default, because AMIRA's own publications carry `dcterms:accessRights` too. Online copies now include `bibo:uri`.

## [2.62.0] - 2026-12-11

### Added

- **A site can state access to its records in *Cite this record*.** The new *Access notice on record pages* setting (Access notices) adds an *Access* row with its text to the citation panel of every record page on that site, stacked like a licence written as prose. The ICDL bibliography, whose records describe articles and books it does not offer, sets it to “This media content is not freely available. Please contact us to request access.”, the text of its old site's lock image. It is empty by default, so AMIRA shows nothing new.
- **Theme setting labels can be translated.** `npm run i18n:extract` now takes a `config/theme.ini` value from the line under a `; @translate` comment into `language/template.pot`; the new setting's label and help text are the first.

### Changed

- **AMIRA's menu copy and count links stay on AMIRA.** The theme attached the section intros and page descriptions in `config/amira-pages.php` to any menu page whose slug matched, and linked the masthead counts to AMIRA's pages, on every site that used it. They now apply only to the site with the slug `amira` (`SiteChrome::PAGES_SITE_SLUG`). Another site on the installation, such as the ICDL bibliography (#50 in MongoDB2OmekaS), shows its own Omeka navigation without AMIRA's copy, and its masthead lists only the corpora it holds, as plain rows, instead of AMIRA's eleven at zero. AMIRA's header, masthead and footer render unchanged.

## [2.61.0] - 2026-12-11

### Added

- **A site can hide the Cluster's social media links.** The footer showed the Africa Multiple Facebook, Instagram and YouTube links on every site that uses the theme. The new *Show the Cluster's accounts* setting (Social Media) turns them off for one site, such as the ICDL bibliography, which then shows only the URLs it sets itself, or none. Sites that never saved the setting keep the links.

### Fixed

- **Resource cards are revealed by one script, not two.** DRE Visualizations 2.64 skips a `[data-rv-reveal]` element that already has a reveal state; the theme's reveal-on-scroll now does the same, so on a page that loads both, each card is observed once. The integration contract checks the new selector on both sides.

## [2.60.0] - 2026-12-07

### Fixed

- **The DOI in *Cite this record* reads like the permanent link under it.** A DOI sat right-aligned and bold beside its label, so most DOIs wrapped into a ragged block with the DOI mark stranded at the far left, centred between the two lines. The row now stacks like *Permanent link*: the label above, then the mark and the DOI on the left. A mark in front of a wrapped link now sits on the first line, wherever it appears.

## [2.59.0] - 2026-12-07

### Fixed

- **A series number sits beside the series title again.** On a podcast or chronicle record, "no. 35" after the series link took the baseline of the link's thumbnail and dropped to the foot of the image, well below and away from "Cluster Conversations". The value is now a centred row, so the number follows the title on its line.

## [2.58.0] - 2026-12-07

### Fixed

- **The header no longer jumps when the logo loads.** The global `img { height: auto }` rule outranked the lockup's own sizing, so the Africa Multiple lockup took no space until its file arrived, then pushed the desktop search bar 219px to the right and the menu row 4px down. The nightly Lighthouse run measured that as a layout shift of about 0.16 on nearly every desktop page. The lockup now has a fixed height, so the width and height in its markup reserve its 219×54 box (187×46 below the large breakpoint) from the first paint. A custom logo keeps the old sizing. Layout shift stays a Lighthouse warning until a week of nightly runs on this release is clean (#45).

## [2.57.1] - 2026-12-02

### Fixed

- **Online copies whose addresses differ only in case both show.** `ValueReader::comparableUrl()` lowercased the whole URL, so `/item/AbC` and `/item/abc` (or two YouTube `?v=` ids) collapsed into one link in *Access to this material* and among the *Same as* identities. Only the host, and a DOI's path, now ignore case: `http://dx.doi.org/10.1/X` and `https://doi.org/10.1/x` are still one DOI.
- **Two tabs no longer overwrite each other's saved citation.** The shortlist answered another tab's save by writing back the citation shown on its own page, so one record open in APA in one tab and Chicago in another kept alternating in storage with no further input. A storage event now only re-reads and redraws the list; loading a record, opening the shortlist and changing the citation style still update it.

## [2.57.0] - 2026-12-02

### Fixed

- **Publications file their place of publication under *Origins & context*.** `marcrel:pup` (on the ERef/EPub publication templates, 416 public records) was swept into *People & roles* by the `marcrel:` role prefix. Coordinates (`geo:lat`, `geo:long`) now join it there, and a project's access contact (`dcterms:mediator`) goes to *Rights & access*; both fell to *Further details*. The tests now cover a live publication template (Book chapter, template 14).
- **A project link saved in the admin form still names its project.** `ProjectCollections::projectsOf()` accepted only `resource` / `resource:item` values, but the Research Items template types `dcterms:isPartOf` as a custom vocabulary, which is what the admin form saves: such a record would have lost its catalogue-record notice and *Access to this material* panel. Links typed to item sets or media are still excluded, and a link must lead to an item of the project class.
- **Cards arrive with their reveal motion again**, instead of snapping in: the transition was declared on the hidden state only, and a transition runs with the value of the state it goes to. Cards not yet scrolled into view now print (the print reset came before the reveal rules in the stylesheet), and a card starting in the bottom strip of a page that cannot scroll it higher no longer stays hidden (`reveal.js` observes the full viewport).
- **The masthead search field's outline clears 3:1** (WCAG 1.4.11) in the balanced and quiet presences (`--field-border`, was 1.9:1 light and 2.3:1 dark) and in bold dark (was 1.6:1); the token lint now asserts it wherever the field's fill does not mark it. The carousel's arrows show their chevron at rest (it was painted the button's own green), and the selected citation style carries a primary underline.
- **Keyboard and screen-reader users can reach the iOS install hint.** It follows its button in the tab order and takes focus on its Dismiss control; before, Tab landed on the theme toggle and closed it.
- "Read the full text" finds a text whose opening is mostly whitespace (OCR and PDF layers), which reported *Could not load*.
- Accessibility: a single-style citation no longer names a plain paragraph (`aria-labelledby` without a role); the item-with-metadata block's field groups are `h3` under its per-item `h2` (were `h4`); the home banner's search form and catalogue column and the record rail carry accessible names; the advanced-search time toggles name their checkbox, not its label.
- Online copies and *Same as* links written two ways (`http://dx.doi.org/…` and `https://doi.org/…`, a trailing slash, `www.`) are listed once, and an IdRef IRI (`…/027193632/id`) shows its identifier, not `id`.
- *Who to ask* no longer offers "the research team" again after naming the PIs when the team is only its PIs.
- A failing DRE Search no longer takes every page down: `dreSearchAssets()` and the header's `dreSearchBar()` are guarded like the other module helpers, logging through `IntegrationWarning` and falling back to core search. `dreSearchAssets()` is no longer echoed before the doctype.
- The Linked resources block runs no further queries for a record nothing links to, and reuses the count it already has; a project's record count hydrates no record.
- The research shortlist's CSV export is served as `text/csv` and its download URL lives a minute (a save sheet on iOS could outlast the second it had).

### Changed

- **The token fallback files carry the `--panel-*` tokens**, which `DESIGN-INTEGRATION.md` publishes as stable: the Sass reader stopped at the first `)` of `am-panel-tokens(var(--surface))` and dropped them. Re-vendor into the modules (`npm run vendor:lint`).
- **The shared token rules see past a `//` comment that names a glob.** `// see asset/img/*.svg` opened a block comment that never closed, blinding the lint to the rest of `_mixins.scss` and all of `_error-page.scss` (and the same in every module's vendored copy). The four values it had hidden are now on the scales: the button padding (`--space-3` / `--space-6`, was 0.7rem / 1.4rem) and line height (`--leading-snug`), and the error-page title's line height (`--leading-tight`).
- The translation template picks up strings marked `// @translate` after a closing bracket or semicolon: *Relevance*, *Date added*, *Item* and *Item set* were missing.
- The theme–module contract accepts DRE SEO 1.3's escaping of the curated citation (`ENT_QUOTES | ENT_SUBSTITUTE`, stricter than the `ENT_QUOTES` it pinned).
- Tests and CI: two layout checks that passed whatever the page loaded now look for the minified scripts; the stale-output check counts `scripts/build-css.mjs` as a CSS input; the contract-drift workflow runs when `dre-tokens-fallback.css` changes; the release workflow requires `asset/js/dist/` in the package.

### Removed

- Dead code: the unused `ubt.webp` image, the resource card's `$isGrid` and `$decorationClass` parameters with the thumbnail-decoration toggle in `browse.js` and its style, unused template locals, an unreachable `readonly` in the pagination, and dead Sass declarations. Internal uses of the deprecated `--line-height-*` aliases now read `--leading-*`.

## [2.56.0] - 2026-12-01

### Added

- **`--sticky-top`**, where sticky panels pin: `--scroll-offset` (the header's height plus a gap) while the header shows, only the gap (`--space-6`) once it has slid away on scroll. DRE Search's filter column reads it; documented in `docs/DESIGN-INTEGRATION.md` and vendored into the modules' token tables.

### Fixed

- The item record's sticky apparatus rail no longer leaves a header-sized gap above it while the header is hidden: it pins at `--sticky-top` and slides with the header.

## [2.55.0] - 2026-12-01

### Changed

- The shared design-token rules (`scripts/lib/token-rules.mjs`, vendored into DRE Visualizations, DRE Search and DRE Linked Data) read a `var()` fallback that Prettier wrapped over several lines as a fallback, not as active lengths; accept `-1px` to `-3px` hairlines such as an inset focus ring's `outline-offset: -2px`; and check two-hyphen logical longhands (`margin-inline-end`) against the spacing scale. The theme's own `pxGeometry` baseline drops from 187 findings to 173.
- The development toolchain's `cross-spawn` (through ESLint) moves to 7.1.2 for a command-injection advisory affecting Windows (GHSA-ghv9-86vm-4v8m), which failed `npm run verify`'s audit; the theme ships none of it.
- The OpenAlex mark is a quarter of its size (about 2 KB instead of 4 KB on every page that lists identifiers): its traced path is rounded to whole units and its sub-pixel arcs dropped, a 0.25% pixel difference at 520px and none at icon size. It is now drawn in `--ink-strong` rather than the surrounding text colour, so inside a link (the rail's *Same as* row) it keeps OpenAlex's black instead of turning link-coloured. DRE Search draws the same path.

## [2.54.0] - 2026-11-30

### Added

- **OpenAlex identifiers carry OpenAlex's own mark** instead of the generic link glyph, in the rail's *Same as* row and in *Identifiers & sources*. The mark is OpenAlex's favicon (public domain, via Wikimedia Commons), drawn in the text colour so it stays visible in dark mode. No record holds an OpenAlex id yet; the badges appear once the sync writes them.

### Changed

- **The token fallback stylesheet can be served beside the theme safely.** `asset/css/dre-tokens-fallback.css`, the theme's tokens resolved for modules to use where the theme is absent, now sits in the `dre-token-fallback` cascade layer and sets its per-mode tokens on `:root` only. Served as it was, its `@media` dark rule outranked the theme's `:root` tokens, and its `[data-theme]` rules gave `<body>` a value of its own for `--ring-focus` and `--glow-sm`, which the theme sets on `:root` alone: an admin's brand colour would have lost to it. A probe on the live site found no token it overrides now, in light, dark or system mode. `npm run vendor:lint` also copies it into the modules, and DRE Visualizations serves it in place of its hand-kept dark aliases.
- Development tooling only: a nightly Lighthouse run whose layout shift is over the threshold now keeps its evidence in the artifact: `<surface>-run<n>-shifts.json`, with every shift's moved elements and their position before and after, and the screenshots either side of the largest shift; the log prints the largest shifts. The desktop shift of `main` by about 0.157 came back on 7 of the 10 nights after 2.51.0 and does not reproduce on a fast machine, so layout shift stays a warning until that evidence finds the cause (#45).

### Fixed

- **The arrow on select menus follows dark mode** ([#69](https://github.com/AM-Digital-Research-Environment/DRE-theme/issues/69)). It was a fixed-blue image (`asset/img/arrow-down-blue.svg`, now removed) that stayed light-mode blue on dark fields, in the theme and in the modules alike. It is now drawn in the field's text colour, so it follows the colour scheme and the brand presets; in forced-colours mode the browser draws its own arrow.

## [2.53.0] - 2026-11-25

### Changed

- **Linked resources show the whole linked set, not one page of it.** The block's head said "25 connections on this page" on a subject that hundreds of records link to, and its relationship buttons, counts and "Sort this page" only knew the 25 cards on screen, beside a separate select that filtered everything. Now:
  - the head gives the total number of linked records, and a status line places the page in it ("Showing 1–25 of 147", "… of 30 matching records", with "Clear filters");
  - the relationships are counted over the whole set, one grouped `COUNT(DISTINCT)` per resource type (never every edge), and those counted links are the filter, replacing both the page-local buttons and the relationship select;
  - a second row breaks the set down by kind of record (resource class, "Unclassified" for records without one) and filters by it (`lr_class`); each row is counted within the other's selection and the title search, a relationship the search empties stays listed but unlinked, and lists longer than nine open under "N more";
  - the title search and the sort (title A–Z or Z–A; `lr_sort`) act on the whole set on the server before it is paged.
  
  Filters are ordinary links and the search a GET form, so everything works without JavaScript; with it the block is swapped in place, its state kept in the address and history, and focus returns to the chosen filter or field. Visibility is still core's builder and `value_visibility` filter, unchanged.

## [2.52.0] - 2026-11-21

### Changed

- Development tooling only: the header's 44px touch targets (theme toggle, install button, menu toggle, search toggle, the menu glyph, the DRE Search suggestions offset) are measured as rendered in `tests/local/header.spec.mjs` at 320, 390 and 1280px, replacing `npm run lint:touch`, whose regular expressions over the Sass broke on reformatting and could not see a later rule overriding a size (#66, part of #33).
- Development tooling only (#65): the design-token lint reports a contrast ground that is missing or no longer a literal instead of quietly dropping every pair on it, and reads `_colors.scss` with the generator's own block parser (`@include`s expanded), now shared in `scripts/lib/scss-blocks.mjs`; the stale-output check counts `package.json` and the lockfile as inputs of both the CSS and the scripts; ESLint ignores `.claude/`, where agent worktrees are whole checkouts; and the fixture script's header names the test that reads its fixtures.
- Sass cleanup, no visible change: three `!important`s that won nothing are gone (the menu drawer's desktop transform, the pager's page field margin, a vestigial `.connection::before` reset), and the one the drawer needs now says why; the theme toggle, menu toggle, submenu caret and install controls lose hover resets aimed at a button mixin that no longer reaches them; a repeated reduced-motion block and a raw media query in the drawer go; and the Linked resources request-state rules move from the research styles into the Linked resources partial (#64).
- The hierarchy page offers the curated sorts of item browse instead of every sortable column, and a grouping with no matching items shows the shared empty state instead of an empty list (#49).
- **A project's page no longer builds Linked resources only to discard them.** Omeka renders every resource-page block before the page chooses, so on a project whose records DRE Search lists, the Linked resources block ran its connection queries, rendered a page of cards and added its script, and then the page dropped it. With DRE Search installed, the block now leaves a marker on a project's page, and `item/show.phtml` renders it for real only where DRE Search's block is empty or absent (#43).

### Fixed

- **Firefox shows the theme's focus ring on buttons.** normalize's `button:-moz-focusring` (a 1px dotted outline) out-ranked the global `:focus-visible` ring, so in Firefox the grid/list toggle, the menu drawer's back button and other buttons without a focus rule of their own showed it instead of the 2px ring. The rule is gone, and a browser test focuses a plain button from the keyboard in all three engines (#41).
- The page-number form under a browse list no longer re-submits the sort that Omeka applies by default. It sent `sort_by=created&sort_by_default=` back, which made the default an explicit sort: a full-text browse lost its relevance order on "Go" while Previous and Next kept it. The form now leaves out what core's own pager leaves out (#42).
- **Menu panel titles are set apart from their descriptions again.** Since 2.32 the main menu's dropdown panels and the menu drawer wrote each page's label as bare link text, so the title styles (weight 600, the strong ink) no longer applied and a title read like its description. The label is back in `.nav-panel__cell-title` (#44).
- **A faulty translation can no longer break every page through the footer.** The footer credit ("Designed & developed by %s"), the error page's status and reason, and the legacy-search redirect still passed a translation straight to `sprintf()`, which throws on PHP 8 when a translation asks for an extra argument. They go through `TranslateFormat` like the record pages, and `npm run lint:templates` now refuses `sprintf()` over a translation and an unescaped `<?= $this->translate(…)` (#51).
- The value-annotation popover marks a private value with the lock icon, as the record does, and triggers core's `view.show.value` event for each value, so modules that add to values reach annotations too (#52).
- **The item-with-metadata block's title follows the page language and links to the item.** On a site that filters values by locale it showed the item's first title, whatever its language; it now shows the title in the page language, declares that language with `lang=` (also when locale labels are hidden), and links to the item like every other card or block title (#53).
- Block headings no longer skip a level under the page `<h1>`: the browse-preview heading is an `<h2>` again, as in core, and so is each item title in the item-with-metadata block. Both keep their size (#53).
- A full-text search of the site's pages ("View all results" under Pages in the site search) shows its query as a filter chip, and an empty result offers the shared empty state with a link back to all pages instead of a bare "No pages found" (#54).
- The footer's contact details link the location when the "Location Link" theme setting is filled in, as the top bar always did (#55).
- **Changing the sort keeps the grid or list view.** The grid/list switch updated the pager but not the sort form, whose hidden fields Omeka builds when the page loads: a new sort brought the list back in the default view, or in the view the page was first loaded with (#56).
- "Read the full text" gives up after 30 seconds on a stalled connection, says it could not load, and can be clicked again. It used to stay on "Loading" until the page was reloaded (#57).
- The "Install app" button no longer announces itself as a collapsed disclosure where it opens the browser's own install prompt; only on iOS Safari, where it shows the "Add to Home Screen" hint, does it carry `aria-expanded`. That hint now also closes when keyboard focus leaves it (#58).
- Without JavaScript, controls that only work through it are no longer offered: the theme toggle (the page follows the system setting), the grid/list switch, and the Linked resources relationship buttons and "Sort this page". The Linked resources "Apply" form, which works without it, stays (#59).
- Script fixes (#60):
  - "Back to top" moves focus to `<main>`, the skip link's target, so the next Tab reaches the home page's search; it focused the content column after the masthead.
  - The research shortlist stores a citation and its download labels with their whitespace collapsed: the template's indentation and line breaks leaked into the CSV and JSON exports.
  - `DRETokens.onThemeChange` calls its listeners only when the mode changes, not each time `data-theme` is rewritten with the same value (as the theme toggle does at load), so a module no longer repaints its charts for nothing.
  - A menu label containing `$&` or `$'` no longer garbles the submenu button's screen-reader label.
- **Signed-in curators see private links in Linked resources again.** The block added its own "public values only" condition on top of Omeka's visibility rules, so it hid private links from the curators who may see them and need to check them. It now applies Omeka's rules alone, as core's own list does; visitors still see public links only (#61).
- Helper fixes (#62):
  - An item set without a "Is Part Of" link finds its project by the shared `dre:id` among `foaf:Project` items only; other records with the same identifier could push the project out of the five results it looked at.
  - On a site that filters values by locale, the record rail glosses "Access rights" in the page language, as the metadata beside it already did.
  - The default brand colour and the check on the "Brand colour" setting live in one place (`BrandPalette`). The layout's own check accepted a colour followed by a line break, which `BrandPalette` then refused, leaving the custom colour without its contrast-safe palette; such a value now falls back to Uni-Grün.
- The Previous and Next buttons under a list are 44px touch targets (`--size-control-lg`), as the paging contract in DESIGN-INTEGRATION.md and DRE Search's pager have them; they were 40px (#63).
- The core search form's submit button (shown without DRE Search) is labelled in the primary fill's contrast colour; it used the page surface colour, which in dark mode is not the colour the fill was checked against (#64).
- **Image alt text follows Omeka's "alt text property" setting.** Browse cards, the file and item-with-metadata blocks, media embeds, the media render and the video embeds each took a media's own alt text, else its title, so the installation's alt-text property was ignored everywhere. They now read core's resolved alt text through one rule (`ValueReader::altText()`), keeping the title as the fallback. In the media list, where the link already reads the title, a thumbnail without a description now has an empty alt instead of repeating it (#48).

### Removed

- Templates nothing renders: `omeka/site/media/search.phtml` (Omeka 4.2 has no public media search route), the pre-4.0 `common/block-layout/item-showcase.phtml` and its styles, and `common/nav-link.phtml`, which `SiteChrome::navLink()` replaced in 2.51 (#50).
- 40 unused `.d-*` display utilities, all `!important`: `utilities/_visibility.scss` now emits only `.d-block` and `.d-xl-none`, the two the header uses (no DRE module uses any). Also a `margin-right` on `::marker`, which accepts no margin. The stylesheet is 1.7 KB smaller (#50).
- Helper output no template reads: `RecordAccess`'s project `sections` and `years` (and `RecordAccess::years()`), `RecordApparatus`'s `identifier`, and `BrowseLayout`'s `setting` (#50).
- Development tooling only: `npm run audit:roadmap`, which clicked DRE Search controls removed in 1.28.1 and so could no longer finish, and the browser-local visual experiments (`npm run test:visual:experiment`, `playwright.visual.config.mjs`, `tests/visual-experiments/`), unchanged since August and pinned to theme 2.29/2.30; the header touch targets they explored are measured by `tests/local/header.spec.mjs` (#66). `npm run audit:surfaces` remains (#46).
- Development tooling only: the npm `overrides` for `glob` and `minimatch`. Lighthouse's `@sentry/node` 11.16.0 now asks for glob 14 itself, so the lockfile resolves the same versions without them and Dependabot can update both again (#47).
- The compatibility rules for DRE Search 1.35.0 in `components/header/_search.scss`, which set the header search bar's layout on DRE Search's internal classes. DRE Search reads the `--dre-search-bar-*` properties from 1.36.0, and AMIRA runs 1.37.1; the theme now names none of the module's classes (#40). **Needs DRE Search 1.36.0 or later.**

## [2.51.0] - 2026-11-19

### Fixed

- **Keyboard navigation in the main menu.** Tabbing along the top row no longer opens every submenu and walks through its links: a panel opens from its caret button or the pointer, and closes on Escape or when focus leaves, also when it was opened by hovering. The parent link no longer carries `aria-expanded` (the caret is the disclosure), and the drawer's parent links now expose their expanded state.
- **The home masthead is inside `<main>`.** The banner's `<h1>` and search used to sit between the header and `<main>`, outside every landmark, and "Skip to main content" jumped past them. `<main id="site-main">` now holds the banner and the content column (`#content`, unchanged), and the skip link targets it.
- A translation with an extra printf placeholder can no longer turn a research-item or project page into an error: translated formats go through the new `TranslateFormat` helper, which falls back to the English text, and `npm run i18n:check` rejects such a translation.
- Linked resources no longer report "failed" over results that loaded when part of the block is missing, and the header's search toggle no longer throws on a panel without a search field.
- A linked-resource heading taken from a property that holds a linked record shows that record's title, not its URL.
- Untagged value annotations no longer declare `lang=""` ("unknown language").
- Switching a browse page from grid to list during Masonry's layout transition no longer leaves cards offset: `browse.js` stops each item's transition before destroying Masonry, so the list view needs no `!important` against inline positions.
- Headings that were not section headings are not headings any more: the footer's contact details (`<address>`), the value-annotation label, and the hierarchy page's item list (an `<h2>`, not an `<h3>` straight after the `<h1>`). The Linked resources section heading sits before its disclosure rather than inside the `<summary>`. All keep their look.
- The Mirador wrapper is a labelled `role="region"`, not `role="application"`, which switched off screen-reader browse mode for the whole viewer.
- The logo link reads as the site title alone: the bundled logo's alt text is empty.
- Escaping: the Linked resources filter labels, the media page and mapping popup links, a block's class attribute and the footer institution logos.
- The breakpoint pairs on the error page no longer overlap at exactly 768px and 600px.

### Changed

- **The header slides with a transform.** Scrolling toggles one class instead of writing `top` and reading the header's height on every frame. A `ResizeObserver` writes the measured height to `--header-height` on `:root`, which the drawer and scroll padding (now owned by CSS alone) follow; the token's `4.625rem` remains the value before the first measurement.
- The navigation-mode script that ran inline in the header is `asset/js/nav-mode.js`, built and unit-tested like the other scripts; the template inlines its minified build.
- `DREUtils` gains `prefersReducedMotion()` (read live), `isPlainClick()` and `normaliseSpace()`, replacing per-script copies; Mirador and the theme toggle follow `DRETokens` instead of watching `data-theme` themselves. The remaining ES5 scripts use the ES2020 style of the rest.
- Item-set browse uses the curated sort selector and shows an empty state, like item browse. Counts in pagination, linked resources and search totals are locale-formatted.
- Search links encode spaces as `%20` rather than `+`.
- Refactoring, no visible change:
  - Templates: shared `common/search-empty` and `common/resource-regions` partials, the item-with-metadata block reuses the media-list partial, and new helpers `SiteChrome` (the AMIRA pages list, loaded once per request, and the single rule for which template owns the `<h1>`) and `ImageDecoration`. `annotations.min.js` loads only where value annotations show; navigation links no longer render one partial each.
  - Helpers: one value-to-link implementation in `ValueReader::entries()` and one value-language rule (`ValueReader::valueLang()`); one classification rule in `ResourceGroups`; `CollectionStats` derives the legacy keys to prune from its integer cache version and reads its metric labels from one list (cache keys unchanged); `HierarchyTree` reads its settings once; helper classes are `final`. Unused code in `RecordIdentifiers` and `BrowseSort` is gone.
  - Sass: one `dark-mode` mixin emits both the manual and the system dark selector; `bp-up`/`bp-down` mixins for width queries; `components/metadata/_metadata.scss` is split into `components/record/*`; the resource-tag, resource-description and page-title partials move from `base/` to `components/`; most `!important`s give way to specificity. A few off-grid paddings move to the nearest `--space-*` token (1–2px).
- Tooling: `npm run build` only compiles, and `npm run verify` runs the lints first; `npm run watch` rebuilds scripts too; `npm version` runs `verify` first and refuses an empty `[Unreleased]`. `lint:templates` also checks helper calls made inside helpers. The minified-build test pass runs only the suites that load theme scripts. `lint:groups` is retired in favour of `tests/ResourceGroupsTest.php`, which gained its checks. Shared readers for `theme.ini`, Sass blocks and the audit browser live in `scripts/lib/`. CI caches Playwright browsers, reads Node's version from `.nvmrc` and runs PHPStan 2.3.6.

## [2.50.1] - 2026-11-16

### Changed

- The integration contract expects DRE Search's `CorpusCounts::METRICS` to end with `clusterChronicles`, after `youtube`, as the theme's `statPages` already did. DRE Search emits it from its new Cluster Chronicles profile (AM-Digital-Research-Environment/DRESearch#64), so the masthead row shows on production once that module is updated and reindexed.

## [2.50.0] - 2026-11-16

### Added

- **The Cluster Chronicles.** The Cluster's writers-in-residence works (item set 50105, resource template 34: essays, poems, photographs and drawings, events) join the outreach collections. The main menu describes a `cluster-chronicles` page as "Writers in residence", and the home masthead links a Cluster Chronicles count to it: the theme's own fallback counts the item set now, and DRE Search's count appears once its `CorpusCounts::METRICS` gains `clusterChronicles` after `youtube`. The site page itself is site content, created in Omeka's admin.
- **A numbered work reads as one row.** A record with one linked series and one `bibo:number` shows "Series: Cluster Chronicles no. 4" instead of the series link and a separate "Number in series" row under Further details.
- **Machine-generated values say so.** A value whose annotation carries `dre:generatedBy` (the Cluster Chronicles' abstracts, written by Claude Haiku 5.5 or Opus 5.5) shows "Machine-generated by" and a link to the model's record under the value, also when the site hides value annotations.

### Changed

- `foaf:depicts` ("Depicts") is placed under People & roles and `bibo:number` beside the series under Origins & context; both used to fall to Further details. The grouping lint and `tests/ResourceGroupsTest.php` now also check the live Cluster Chronicles template (`tests/fixtures/cluster-chronicles-template.json`, refreshed by `npm run fixtures:refresh` with the Research Items fixture).
- Linked-resource cards raise the first letter of a record's class, so FaBiO's lower-case labels ("poem", "still image") match "Event" on the Cluster Chronicles series page.
- The masthead's statistics cache moves to `v11` and its item-set map to `dre_stats_set_ids_v3`; both earlier keys are pruned.

### Security

- Development tooling only: npm `overrides` lift `minimatch` to 11.0.7 (GHSA-g3hv-75wg-m249, ReDoS in 10.x) and, with it, `glob` to 14.0.4, the first release built on minimatch 11. eslint 10.14.0 and Lighthouse's Sentry bundler plugins still ask for minimatch 10 and glob 13; both only call `new Minimatch().match()`, `minimatch()` and `glob()`, which minimatch 11 and glob 14 keep. eslint lints the same files as before. Drop the overrides once eslint and Sentry depend on these versions themselves. Nothing in the release zip changes.
- The overrides now pin `minimatch` 11.0.8 and `glob` 14.0.6. eslint 10.15.0 asks for minimatch 11 itself, so only Lighthouse's Sentry plugin still needs them.

### Changed

- Development tooling only: Playwright 1.65.1, eslint 10.15.0, jsdom 31.0.1, Sass 1.108.2, stylelint 18.0.0 with stylelint-scss 7.5.0 (the first release that accepts stylelint 18), postcss 8.5.33, chrome-launcher 1.2.3 and globals 17.14.0. The compiled stylesheet is byte-identical. jsdom 31 reports `readyState` as `interactive` once a document is parsed, so `DREUtils.onReady` callbacks now run at once in the unit tests, as they do in browsers; the legacy-filter history test now changes the URL after the scripts load, as a real back navigation would.

## [2.49.0] - 2026-11-11

Released together with DRE Search 1.36.0, DRE Visualizations 2.51.0, DRE SEO 0.17.0 and DRE Linked Data 0.7.0. CI's `module-integration` job (which the release workflow reuses) now checks the theme–module contract against each module's default branch, so those releases are the minimum this theme is tested with.

### Added

- **The contract between the theme and the modules is written down and checked.** `docs/INTEGRATION-CONTRACT.md` lists every PHP and DOM name the theme shares with DRE Search, DRE Visualizations, DRE SEO and DRE Linked Data — the view helpers `dreSearchAssets`, `dreSearchBar`, `dreCitation`, `dreBreadcrumb` and `dreLinkedData` with their signatures and return shapes, the `DRESearch\Search\CorpusCounts` service, DRE Search's route, `research_items` profile, `project_id_s` facet and project-records block, the search bar's custom properties, the page events the theme's templates trigger, `data-rv-reveal`, `window.DRETokens`, `window.DREUtils`, `RV_LIBS`, `RV_MAP_CONFIG`, the `describedby` and `alternate` head links and the shared identity table — with who provides and consumes each, and what happens without it. Every consumer guards these names, so a rename used to degrade silently. `npm run check:contract` now asserts, against the module checkouts, that each still exists on both sides (`scripts/lib/integration-contract.mjs` is the list, and the document must name every entry); CI's `module-integration` job checks DRE SEO and DRE Linked Data out for it, the weekly `Contract drift` workflow runs it too, and `npm run verify` runs the theme's half (#36).

### Changed

- **The header search bar is laid out through DRE Search's public custom properties.** The desktop field's height and its full-width suggestions, and the mobile magnifier's drop-down field and suggestions, are set with `--dre-search-bar-*` properties on the theme's own wrappers instead of overrides of DRE Search's internal `.dre-search-bar__input-wrap` and `.dre-search-bar__suggest` classes. The header looks exactly as before. DRE Search 1.35.0 does not read the properties yet, so the old overrides stay in a marked block of `components/header/_search.scss`, to delete once the DRE Search release that ships them is deployed. A new browser test checks the bar's geometry with the sibling DRE Search build, with and without that block (#36).

- **Collection statistics and integration warnings keep the settings table tidy.** When the counts fallback (no DRE Search) finds no public records for a template label or item-set title, it logs which ones, once an hour, instead of showing 0 with no other sign of a renamed template. The first computation under a new cache key deletes the site's keys from earlier cache versions, which nothing deleted before. When the hourly cache expires over stale counts, the recomputing request takes the retry marker first, so the requests that land meanwhile serve the stale counts instead of all recomputing and rewriting the row. Integration warnings keep their rate-limit timestamps in one settings row, pruned of entries older than an hour, instead of a row per component that was never deleted (#35).
- **The address-bar tint follows the visitor's theme choice.** The two `theme-color` metas followed the operating system only, so a visitor who chose dark on a light system got a light bar over a dark page; the theme toggle now points both at the applied theme (#35).
- **Tooling.** `npm run lint:php` without a PHP still passes locally, but now says loudly that nothing PHP was checked, and fails under `CI=true`. `npm run lint:phpstan` runs CI's PHPStan gate with one command (opt-in: `OMEKA_PATH`, `PHPSTAN`). `npm run lint:templates` refuses `echo $translate(…)` without escaping, and the 54 such echoes in 14 templates now go through `escapeHtml()`. Dead styles removed: the linked-resources search box and type pills (`.resources-linked__search`, `.lr-search__*`, `.lr-type`), which no template emits (two of the focus rules #28 fixed were among them); and the unstyled `media-object`, `media-object-section` and `regions-container--main` classes are no longer emitted. The navigation, menu drawer and carousel transitions use the motion tokens instead of raw durations (#34).
- **Tests render what they used to read as text.** Item and item-set browse, an item set's page, the media page, the hierarchy page, the footer and its partials, the numeric data-type inputs and the page-title and item-with-metadata blocks are now rendered by `tests/TemplateRenderTest.php`; before, a typo in any of them was a 500 no test saw. Source-text checks they replace are gone. The design-token ratchet counts findings per rule and file: an allow-listed file can no longer gain violations unseen, and one that loses some fails until `--update-allowlist` lowers its count (#33).
- **AMIRA page slugs and menu copy live in one file.** The main menu's section intros and page descriptions, and the page each home-banner count links to, were hard-coded in `view/common/nav-menu.phtml` and `banner.phtml`, and the slugs again in the production smoke inventory. They are now `config/amira-pages.php`, which the templates and the PHP tests include, and which `scripts/lib/amira-pages.mjs` reads for `tests/browser/surfaces.mjs`, so the inventory cannot name a page the theme does not. The copy is still extracted for translation (#32).
- **One value reader, one project rule, one number formatter.** How a value becomes a label and a link, the web address it holds, a bare DOI, a comparable URL and a known host are read in one place, the new `ValueReader` helper, instead of five copies across `RecordAccess`, `RecordApparatus`, `RecordIdentifiers` and `RecordLinkedData`. The copies had drifted: a DOI entered as `doi:10.…` is now a link in the rail and the access notice too, not only in the identifier list; a `www.` URL is the same identifier everywhere; and a Custom Vocab value that links to a record reads as the record's title in the rail. "Is this a project?" is `ProjectCollections::isProject()` / `projectsOf()` everywhere (`RecordAccess` also accepted links to item sets and media, which on AMIRA are never projects). Counts go through the new `FormatNumber` helper (`NumberFormatter` with the site locale): the project statement's "Search its 1,234 records" used `number_format()` and so ignored the locale (#31).

- **"More about access" renders without configuration.** The access notices linked to the page under the *Access page slug* setting, which defaulted to `access`; the menu's Access & contact page, and the one AMIRA publishes, is `access-contact`, so the link never appeared. The default is now `access-contact`, and a site whose saved settings still hold `access`, with no page under it, gets the `access-contact` page (#30).
- **Hausa is left-to-right in the web app manifest.** It was in the right-to-left list; Hausa is written in Latin script (#30).
- **Pagination markup.** The unavailable Previous/Next arrow was a `<span disabled>`, which is not valid HTML and told assistive technology nothing; it is now announced as an unavailable link (`aria-disabled="true"`, named Previous or Next). Previous is `previous` whether it is a link or not (the span was `prev`). Item, item-set and hierarchy browse pages show two pagers, which were two landmarks both named "Pagination"; they are now "Pagination, top" and "Pagination, bottom" (`$this->pagination('common/pagination-top')`, `-bottom`). `tests/PaginationTest.php` renders the template (#29).
- **Focus rings survive forced-colours mode everywhere.** Six focus styles (the linked-resources filter field, tabs, relationship pills and cards, the full-text panel and the research view toggle) paired their ring with `outline: none`, so Windows High Contrast showed no focus at all. They now use `outline: 2px solid transparent`, as `docs/DESIGN-INTEGRATION.md` requires, and Stylelint refuses `outline: none` / `outline: 0` in the Sass (#28).
- **`npm run vendor:lint` finds DRE Search again.** It looked for `../DRE-Search`, a folder no local checkout is called, so it skipped DRE Search with a warning and `--check` passed without checking it. The sibling checkouts are now resolved in one place (`scripts/lib/siblings.mjs`: `../DRESearch`, with CI's `../DRE-Search` as a fallback), which the module browser tests and the acceptance audits use too. A module that is not checked out is reported as missing, and `--check` fails on it (#27).

## [2.48.0] - 2026-11-06

**Deploy after DRE Search 1.35** and its Research items reindex: until the index has `project_id_s`, the project records links open a search that fails.

### Changed

- **Project records links use the project's id.** "Search its records" and the project browse link open DRE Search on `f.project_id_s=<item id>` instead of the project's title, so they keep working when a title changes and never mix two projects with the same title (DRE Search #45). The filter chip still shows the title.

## [2.47.1] - 2026-10-29

### Fixed

- **"Read the full text" on a private full text.** A signed-in curator got "The full text could not be loaded" on a record whose `bibo:content` is private: the link fetched the record from Omeka's API, which never reads the sign-in session and so leaves private values out. A private text now loads from the record page itself (`?full-text=1`, which renders every full text whole and, without JavaScript, is where the link leads). Public texts still load from the API.

## [2.47.0] - 2026-10-29

### Added

- **Error pages of the theme's own.** A missing page (404), a private record (403) and any other error now render in the site's chrome with a plain explanation, the ways back in (home page, browse records) and, for 404 and 403, a search field that goes to DRE Search when the module is installed. They replace Omeka core's bare pages, whose only advice was the back button, and are marked `noindex`. Exception details still appear when PHP's `display_errors` is on.

### Changed

- **Minified scripts.** The theme's own JavaScript is served minified from `asset/js/dist/`, built by esbuild with source maps: about 11 KB gzipped instead of 26 KB across all scripts. The sources in `asset/js/` are unchanged and remain what you edit. The unit tests run against both, the local browser tests against the minified files, and CI fails a `dist/` that does not match its sources.
- **PHPStan level 6.** Every view helper documents its parameter and return types, with exact array shapes where a helper builds a fixed one. The types are PHPDoc only, so nothing changes at runtime.
- **Stylelint** checks the Sass for correctness (unknown properties, units and selectors, invalid colours, duplicate or overridden declarations) as part of `npm run lint` and `npm run verify`. The current sources pass it unchanged.
- **Release workflow.** The package check reads its exclusions from `.gitattributes` instead of restating them, and allowlists the files at the package root, so a new top-level file cannot ship until it is either listed or excluded. A tag on a commit that is not on `master` is refused. Building and verifying the package now run with a read-only token; only the final job, which runs no repository code, can write the release.
- **Dependency audit with written exceptions.** `npm run verify` runs `npm run audit:deps` instead of a bare `npm audit --audit-level=high`. A high or critical advisory still fails, unless `scripts/lib/audit-exceptions.mjs` lists it with the reason it cannot be fixed or reached; an exception npm can now fix, or that no longer appears, fails as well, so the list cannot outlive its reason.

## [2.46.0] - 2026-10-27

### Added

- A nightly Lighthouse audit of the production smoke pages, on mobile and desktop. Accessibility and SEO fail the run; performance, layout shift and the other metrics only warn for now. Pages that are noindex by design (media records, the federated search) are not held to the SEO score. The job summary lists findings and the JavaScript and CSS each repository served under that repository's name, so a slow or broken block points at the module that owns it. See *Lighthouse* in `docs/TESTING.md`.

## [2.45.0] - 2026-10-26

### Removed

- The row of identifier pills under an item's title. The same identifiers already appear under *Identifiers & sources* and in the rail's *Same as*, so the row only repeated them.

### Fixed

- On wide screens an item page showed *Save record* twice, under the title and in the rail. The copy under the title is now hidden from the width where the rail sits beside the record, as intended; on narrower screens, where the rail drops below the record, it still shows.

## [2.44.1] - 2026-10-26

### Changed

- Development dependencies updated: Sass 1.106, ESLint 10.13, Playwright 1.64.1, axe-core/playwright 4.14, PostCSS 8.5.31 and jsdom 30.1.3. The compiled stylesheet is unchanged.

## [2.44.0] - 2026-10-23

### Added

- **Reconciled identifiers under the title.** A person, subject, place, institution or publication reconciled with another register now shows a row of links under its title: the register's own mark (the ORCID iD, the Wikidata barcode, the GND hexagon, the Library of Congress tile, the DOI disc) and the identifier, each opening the record in that register. They come from `dcterms:identifier` URI values and `bibo:doi`; literal identifiers and unknown hosts are left to the record. The same marks lead the DOI and *Same as* rows of the rail and the identifiers in *Identifiers & sources*. New helper `RecordIdentifiers`, registered in `theme.ini`.

## [2.43.0] - 2026-10-22

### Changed

- On every item page, *Linked resources* now comes first after the record, ahead of the visualisations, whatever order the blocks have under Resource pages. A person's publications or a project's members used to sit below several screens of charts. A project's *Project records* block still comes first and still replaces *Linked resources*.
- On a card (*Linked resources*, browse and search results), "Save record" is now a bookmark icon instead of a full text button repeated under every card. In *Linked resources* it sits in the card's top corner. It fills once the record is saved, keeps a "Save record" tooltip, and screen readers still hear "Save record: *title*". On a record page the button keeps its label, with the same bookmark in place of the old check mark.

## [2.42.0] - 2026-10-16

### Changed

- On an item page, the rail (*Access and contact*, *Cite this record*) now ends with the record. The blocks after it, such as a project's records, its visualisations and Similar items, take the full page width instead of running beside an empty rail column.
- On a project page, DRE Search's *Project records* block comes first after the record, ahead of the visualisations, whatever order the blocks have under Resource pages. The list used to sit below several screens of charts.

## [2.41.0] - 2026-10-15

### Changed

- A project page no longer opens with the "About these records" statement. It is the project's own page: its description, team and visualisations are on it. The rail's first panel becomes *Access and contact*: whose descriptions these are (the project team, following the DRE's curation guidelines), the project's records ("Search its 487 records", with the collection's name when it differs), who to ask, and the DRE as fallback. A project's access request and error report now carry the project's id and title.
- On a project page, DRE Search's *Project records* block (DRE Search 1.29) replaces *Linked resources*. On every project the only links pointing at it are its own records ("Parent project"), so the search, with its facets and sort, now lists them. Without that block, *Linked resources* stays.

### Fixed

- Item lists still offered every numeric sort after 2.40.0, now behind *Title* and *Date added*. Numeric Data Types adds its sorts from the `view.sort-selector` event, which core fires after taking the theme's list. The theme now fires the event itself and curates what comes back: *Title*, *Date* / *Date Issued* / *Date Created*, *Date added*.
- The DRE Visualizations dashboard on item pages loaded its scripts out of order and broke ("dashboard-core.js must load before graph-canvas.js"). The item page rendered its blocks before triggering `view.show.before`, the event modules use to add the scripts those blocks need. It is now triggered first, and its output still prints in the same place.

## [2.40.0] - 2026-10-15

### Changed

- A research project's page is now the place to read its records. Its statement links "Browse the 487 records of *Project*" to DRE Search with the project facet applied (`?profile=research_items&f.project_s=…`), where they can be filtered further, instead of to the project's item set. The count is the number of records that link to the project through `dcterms:isPartOf`. Without DRE Search the link opens core's item browse filtered the same way. When the item set names the corpus differently from the project, the statement names it too: "They form the collection *U-Matic Tapes of the Liberia Broadcasting System*." The new `ProjectCollections` helper resolves the project of an item set and the item sets of a project. It uses the set's `dcterms:isPartOf`, else the shared `dre:id`, and still pins no Omeka ids.
- An item-set page has a breadcrumb. When the set holds a project's records it says so and links to the project ("These records come from *Project* …"). DRE SEO 0.15 redirects such a page to the project; this notice covers sites without it. Its *Search these records* link opens the project's records in DRE Search, not the whole archive.
- Item lists offer fewer sorts: Title, the dates a reader sorts by (`dcterms:date`, `dcterms:issued`, `dcterms:created`, under their plain labels) and *Date added*. Before, an item-set page offered 25, one for every numeric property and data type, such as "page end (numeric:integer)". A sort already in the URL still works.

### Fixed

- The *Next* and *Previous* page arrows were invisible in dark mode. `a.button:link` painted them in the ink meant for a filled primary button, dark on the transparent secondary button.

### Added

- A principal investigator named in *Access to this material* or in a project's statement gets a *staff page* link after their name when their Person item has a `fabio:hasURL`: *Vierke, Ulf (staff page)*. The name still opens the Person record. A contact set by `dcterms:mediator` gets the link the same way. MongoDB2OmekaS writes the URL from `dev.persons.url`, and 48 of the 68 project PIs have one (issue #10).

## [2.39.0] - 2026-10-15

### Added

- Item and media pages show a breadcrumb above the title: *Home › Publications › record*, where the middle crumb is the record's item set (a research item's project, *Publications*, *Institutions* …) and a media page sits under its item. The trail comes from DRE SEO 0.14.0's `dreBreadcrumb()` helper, the one its `BreadcrumbList` states, so the visible trail and the structured data agree. Without the module the record sits under the home page alone.

### Changed

- A long full text (`bibo:content`) renders its first 2,000 characters and a *Read the full text* link with its length ("about 125,129 words"). The link loads the rest from the record's API representation and puts it in place. Item 41980's page drops from 1.1 MB to about 170 KB. Search engines index only the opening; the abstract and the other metadata stay in the page. Without JavaScript the link opens the text as JSON. Texts under 3,000 characters still render whole, as do records embedded by a page block.
- jQuery and Omeka's `global.js` no longer block rendering. Every external script the page loads in the classic way is deferred, in document order, so a script that calls `$`, such as core's lightGallery set-up, still runs after jQuery. Core's inline `Omeka.jsTranslate` snippet runs as a module, right after `global.js`.

## [2.38.3] - 2026-10-15

### Added

- The main menu has an intro and descriptions for an *Access & reuse* section: a hub page with the slug `access-reuse` and its *Access & contact* (`access-contact`) and *Linked open data* (`linked-open-data`) pages. They appear once the site's navigation has that section.
- *Semantic map* (`semantic-map`) has a description in the *Visualisations* menu: "Records grouped by meaning".

### Changed

- *Cite this record* labels a record's licence *Licence of the material*, not *Licence*. It is the licence of the material the record describes; the record itself is CC0, and the bare label beside the citation read as the licence of the description.

## [2.38.2] - 2026-10-15

### Added

- A project's statement ("About these records") links to the project's records: "Browse the 110 records of *Museu Afro-Digital*". The link leads to the project's collection, the item set that shares the project's `dre:id`, so the theme still pins no Omeka ids. There is no link when that collection is missing, private or empty.

### Changed

- *Cite this record* no longer repeats the permanent link under a citation that already ends with it. Copying the link is now its own *Copy link* button beside *Copy citation* and *Save record*, not a small button after the wrapped URL. The *Permanent link* row stays where no citation shows the link.
- On item-set and media pages, the permanent link's *Copy* button sits on its own line under the URL.
- The text of the "About these records" and "This page is a catalogue record" notices now fills the width of their box.

### Fixed

- Secondary buttons no longer lift on hover. *Copy citation* jumped while *Save record* beside it stayed still, because it also carried the primary button class.

## [2.38.1] - 2026-10-15

### Changed

- In *Access to this material*, the DRE's email address now opens a pre-filled access request, like *Report an error in this record*. The subject carries the record's id and title, and the body carries its permanent link and asks what the visitor would like to access and why. Before, it opened an empty email.
- Links to collections.uni-bayreuth.de are labelled "Collections@UBT, University of Bayreuth", the site's own name, instead of "UB Digital Collections".

## [2.38.0] - 2026-10-15

### Added

- With [DRE Linked Data](https://github.com/AM-Digital-Research-Environment/DRE-LinkedData) installed, the record's side column shows its linked data. ([#11](https://github.com/AM-Digital-Research-Environment/DRE-theme/issues/11))
  - **Permanent link:** the record's persistent URI (`/resource/{id}`, which leads to the page) replaces the page address, with its own *Copy* button. "Copy link" on authority records and the citation fallback copy it too. Without the module, or for a record it does not publish, the page address serves as before.
  - **Linked data:** the record's Turtle, N-Triples and JSON-LD documents, as links to follow rather than files to download, in the order the module lists them.
  - **Same as:** on persons, subjects, places and organisations, the external records the entry is the same as, named by register with their identifier: Wikidata, GND, ORCID, VIAF, Library of Congress, GeoNames, ROR and others. A DOI already shown in its own row is not repeated. This needs DRE Linked Data 0.3.0; with 0.2.0 the row is simply absent.
- Item-set and media pages show a compact *Linked data* block with the same permanent link, formats and external records.
- Access-rights values carry a plain-language explanation, in the side column and in the record's metadata, taken from the public description of the linked Access Right record. "Public", for instance, can now say that the description is public while the material may still be restricted. Nothing is added where the record has no description. ([#10](https://github.com/AM-Digital-Research-Environment/DRE-theme/issues/10))
- New *Append installation title to page titles* setting under *General*, off by default.

### Changed

- Page titles now read "Record · Site title". The installation title no longer follows every title; the new setting brings it back. The home page is titled with the site title alone, not "Home · Site title".
- Favicons, the Apple touch icon and the light/dark `theme-color` are now on every page, whatever the *Enable app install* setting. That setting now governs only the app manifest, the install button and the mobile web-app metadata.
- The "This page is a catalogue record" notice is now a note within the record rather than a second complementary landmark, so screen readers list the side column as the page's only complementary region.
- `npm run vendor:lint` also refreshes the vendored token lint in DRE-LinkedData, and the *Contract drift* check covers it.

### Fixed

- Metadata values with no language no longer carry an empty `lang=""`, which declared them in an unknown language and overrode the page language (27 values on item 8698, for example).
- A video or other embed whose title is just its source address no longer uses that address as the thumbnail's alternative text; the item's title is used instead.
- The Previous and Next links of the linked-resources list are marked `rel="nofollow"`, a hint to search engines not to crawl every page of every filter.
- The *Access & contact* page is looked up once per request rather than once per notice.

## [2.37.2] - 2026-10-15

### Changed

- The "This page is a catalogue record" notice now spans the full width of the record and is shorter. Its "How to request access" link is gone, since *Access to this material* sits beside it. It names the project or collection the record comes from instead of calling it a research project, because ILAM and BayGlo are external collections.
- Records that show images no longer call them "previews", and no longer say that AMIRA holds only the description. Some records carry the whole document (Museu Afro-Digital's postcards); others carry only part of it, such as a disc label or a frame grab. The notice now says the images or files are copies for reference that may show only part of the material, and *Online copy* lists "On this page, possibly in part" before any external link.
- *Access to this material* is shorter: three label/value rows (*Online copy*, *Who to ask*, *No reply?*) and one *Report an error in this record* link.
  - *Who to ask* names the project's principal investigators and links to the project page for its research team, so a large team never becomes a list in the side column.
  - A project with researchers but no PI points to its team instead of the DRE.
- The side column no longer scrolls on its own beside the page. *Access to this material* scrolls away with the page, and only *Cite this record* stays pinned below the header, on screens tall enough to hold it.

## [2.37.1] - 2026-10-14

### Fixed

- Ships the access notices of 2.37.0, which was tagged but never packaged: a redundant check in the new access helper failed CI's static analysis (PHPStan), so the release workflow stopped before building the zip. No change in behaviour.

## [2.37.0] - 2026-10-14

### Added

- Research records now say plainly, under their title, that AMIRA holds only a description of the material: the material itself is kept elsewhere and cannot be obtained through the site. When a record shows images, the notice says they are previews. ([#10](https://github.com/AM-Digital-Research-Environment/DRE-theme/issues/10))
- A new *Access to this material* panel leads the record's side column, above *Cite this record*. It answers three questions:
  - **Online copy:** each link is named after the system it leads to (UB Digital Collections, RDSpace, the publisher's page or the website's address), with a note that access there may be restricted. A record with no link says so.
  - **Who to ask:** the contact comes from the record's project. It is the project's `dcterms:mediator` if one is set, otherwise its principal investigators, otherwise the DRE mailbox. When the PIs are the contact, the institution named under *Current location* or *Repository* is named as not the contact for access.
  - **Something wrong?** A report of a mistake goes to the DRE through the ContactUs module's form when that module is active, and otherwise as an email pre-filled with the record's id and permalink.
- Project pages carry a standard statement: whose metadata this is, that the researchers are responsible for its accuracy, that AMIRA does not hold the material, and who to contact.
- New *Access notices* theme settings: switch the notices on or off, set the mailbox (default `africamultiple-digital@uni-bayreuth.de`), and set the slug of an optional "Access & contact" page, which the notices link to once it is published.

### Changed

- On wide screens, the record's side column now scrolls on its own when its panels are taller than the window. Before, the foot of a sticky column taller than the screen stayed out of reach until the end of the page.

## [2.36.0] - 2026-10-14

### Changed

- On phones and tablets, "Cite this record" (with the DOI, licence and Save record) now follows the record directly. Linked resources and the visualisation blocks come after it. Before, the panel came last, below every visualisation. On wide screens the panel stays in the sticky column beside the record. Printed records also put the citation before the linked resources and visualisations.

## [2.35.4] - 2026-10-14

### Fixed

- The Linked resources filter (relationship dropdown, title search and Apply) is laid out as a proper form again. It had inherited the old resource-type switch's pill styling, which wrapped the controls in a rounded capsule. The dropdown no longer puts an "Items" heading over its options when items are the only linked type; its first option now reads "All relationships". The filter is hidden when there is a single connection and nothing to refine.

## [2.35.3] - 2026-10-12

### Fixed

- Google search results now show the real Africa Multiple compass beside the site, not a redrawn compass on a green tile. Google picks the largest icon a page declares, and that was the 180px Apple touch icon, a vector re-draw. Every icon (touch icon, installed-app icons and favicons) is now resized from a 1024px master cut from the Cluster's official print logo. 192px and 96px favicons are also declared for search engines.

## [2.35.2] - 2026-10-11

### Fixed

- In the Visualisations menu, YouTube now has a description ("Video trends & playlists") like the entries beside it. The panel looks descriptions up by page slug, and `youtube-visualisations` had no entry.

## [2.35.1] - 2026-10-09

### Removed

- The home masthead no longer looks for DRE Visualizations' precompute. It read `modules/DreVisualizations/asset/data/`, which DRE Visualizations 2.29+ no longer publishes (its snapshot moved to private storage), so this source had silently stopped matching. Its figures were a copy of DRE Search's source counts anyway, and those stay the first source. Without DRE Search, the theme's own Omeka API counts take over, with the same ten metrics in the same order.

### Fixed

- The nightly live smoke test reads DRE Visualizations' snapshot through `/s/amira/dre-data/`, as 2.29+ serves it, instead of the purged public path. When it fails now, the message says the snapshot was withdrawn and to run Regenerate now. `docs/RELEASE-DEPLOYMENT.md` describes the private storage and the withdrawal on every Omeka write, in place of the old advice to back up `asset/data`.

## [2.35.0] - 2026-10-09

### Changed

- An authority record (a person, place, subject heading, journal …) that DRE SEO 0.11+ cites as an entry of the database (`citeAs: 'entry'`) gets the panel title "Cite this record" and a "Copy citation" button. The copy fallback is the citation text, not the permalink. With an older module, such records keep the "This record" panel and "Copy link".

### Development

- The module integration spec runs a DRE Search block under the theme's prose list rhythm (`ul li { margin-bottom }`). It checks that the active-filter chips stay on the result count's line and that facet counts end at least 12px inside an overlay scrollbar's edge. Run against DRE Search 1.26.3, it fails on the 4px offset.

## [2.34.0] - 2026-10-08

### Added

- **Shared interaction contract:** `docs/DESIGN-INTEGRATION.md` now states the
  behaviour the theme, DRE Search and DRE Visualizations must implement the
  same way. It covers:
  - focus rings that survive forced-colors mode;
  - form-control outline, radius and height;
  - the loading, empty, error, unavailable and no-JavaScript states;
  - tabs, disclosure popovers, copy feedback, fullscreen and heading levels;
  - `window.DREUtils` as a public API;
  - the shared basemap configuration and MapLibre locale;
  - the number locale and print;
  - a wording glossary.
- **The theme tested with its modules:** `tests/local/modules.spec.mjs` mounts
  DRE Search's and DRE Visualizations' built front-ends inside the
  PHP-rendered theme chrome. It covers:
  - the heading outline and overflow;
  - the theme toggle reaching each module;
  - axe in both modes;
  - field outlines and forced-colors focus;
  - search interactions and their states;
  - print;
  - the chart data tables.

  The `module-integration` CI job checks the three repositories out side by
  side to run it. Locally it skips when the siblings are absent.
  Every themed page in it also carries a Mirador-style import map after the
  module's own head, and the spec requires a bare-specifier import through it
  to resolve. Firefox discards an import map that follows any module load or
  `modulepreload`, which is how DRE Search 1.24–1.26.0 left Mirador blank there.
- **Contract drift workflow:** checks out both modules and fails when their
  copies of the token lint or the generated token table fall behind the theme.
  It runs on changes to those files, weekly, and on demand.
- **Tamper check for the vendored copies:** `npm run vendor:lint` also writes
  `scripts/lib/VENDORED.sha256` into each module. Each module's `lint:tokens`
  refuses to run when a copy no longer matches it.
- `CONTRIBUTING.md` and `.nvmrc`, matching the module repositories.
- **Token lint, bridge fallbacks:** the shared rules now check both branches
  of a mode-dependent bridge fallback, `cssColor('--ink', dark ? … : …)`. A new
  `bridgeAlias` rule rejects binding a bridge function to another name
  (`var c = ns.cssColor`), because calls through an alias escaped the fallback
  check entirely. That is how DRE Visualizations' chart chrome kept a retired
  palette.

### Changed

- **Print:** DRE Search blocks are no longer hidden from print. The module
  prints its results and hides its own controls. A `<button>` whose label is
  content (a project or role chip) opts out of the print sheet's hide-every-button
  rule with `data-print`.
- `DESIGN.md` now describes the light/dark toggle as it is built: its label
  names the action and it carries no `aria-pressed`.
- The README's development setup uses `npm ci`, as `docs/TESTING.md` already
  did.

## [2.33.4] - 2026-10-07

### Removed

- **WissKI URL:** `dre:wisskiUrl` is no longer placed under "Identifiers &
  sources". WissKI was retired on 2026-10-07, and the property is being cleared
  from every AMIRA item and from the Persons and Research Items templates. Until
  that cleanup reaches a record, its leftover WissKI URL renders under "Further
  details". The template fixture drops the property to match (98 properties).

## [2.33.3] - 2026-10-07

### Changed

- **"Save record" moves into the record box:** on item pages it now sits
  beside "Copy link" in the "This record" box, styled as the same secondary
  button. The sticky rail keeps it in view while reading. Below the `$lg`
  breakpoint the box drops under the whole record, so the button under the
  title takes over at those widths. Only one of the two shows at any width,
  and both stay in sync. Media pages, and items without the box, keep the
  button under the title.

## [2.33.2] - 2026-10-07

### Fixed

- **Menu flash on page load:** since v2.32 every page painted the whole menu
  tree expanded (and hid the hamburger) until `navigation.js` initialised at
  DOMContentLoaded, then snapped it shut. That was most visible on heavy record
  pages. The expanded list is now the fallback only without JavaScript, or
  when `navigation.js` has still not initialised by window load (`.nav-failed`,
  set by the header's inline script). With JS the closed inline row or the
  drawer toggle paints from the start.
- **Value annotations open on load:** with the site's annotation setting on
  "expanded", v2.33 opened every annotation popover on load, over the record.
  Popovers now always start closed. Core itself never expands them, because it
  casts the setting to a boolean.
- **Value annotation layout:** core renders an annotation's values through
  `common/value-annotation-resource-values`, which fell through to the grouped
  record template. Each popover got section headings, a "Copy section link"
  button and the label rail, which squeezed values into a column one letter
  wide. A theme override now renders a flat label-over-value list, with linked
  records as title links and no thumbnail.

### Changed

- **Full text last:** `bibo:content`, the extracted full text of open-access
  publications (often 100–200 KB), moves from "Description" to its own "Full
  text" group. That group renders after every metadata group, "Further
  details" included, so the metadata is no longer buried below the text.

### Removed

- **Record contents and section links:** the "On this record" contents nav,
  the "Copy section link" buttons, the self-linking group headings and
  `asset/js/section-links.js` (all added in v2.32). A record is now just its
  grouped fields. Sections keep their `id`s, so fragment links still resolve.

## [2.33.1] - 2026-10-06

### Development

- **ESLint:** ESLint 10 (`eslint.config.mjs`, the recommended rules) replaces
  the parse-only `scripts/check-js.mjs` as `npm run lint:js`, so it runs in
  `build`, `verify` and CI. Theme scripts are linted as ES2022 browser scripts
  (the Safari 16.2 floor), the tooling and tests as Node modules. Its first
  run found unused catch bindings (now ES2019 `catch {}`), redundant regex
  escapes in the shortlist export, ambiguous regex spaces and literal BOM
  bytes in a script comment. None changed behaviour.
- **Layout test:** `tests/LayoutTest.php` renders the real `layout.phtml`, the
  page every request goes through, with its header, banner, footer and
  shortlist partials and the theme's own helpers. It covers:
  - brand and colour fallbacks, including CSS injection
  - PWA on and off, and shortlist off
  - script order and the font preload
  - home vs interior masthead, and a single h1
  - banner stat rows
- **Header and reveal tests:** `tests/js/chrome.test.mjs` covers scroll
  padding and header auto-hide, and that `reveal.js` leaves on-screen cards
  alone and hides nothing under reduced motion or without
  IntersectionObserver.
- **PHPStan in CI:** PHPStan 2.3.0 (level 5, PHP 8.1–8.5) analyses `helper/`
  against the unpacked Omeka S release. Its first finding, an unused closure
  variable in `HierarchyTree`, is fixed.

## [2.33.0] - 2026-10-06

### Fixed

- The home stat band's API fallback counts **Publications** as members of the
  public *Publications* item set, matching DRESearch and the DRE Visualizations
  precompute. It used to add up nine resource-template labels. That missed
  every template added since (Research data, Newspaper article, Encyclopedia
  entry and the other 24-32 types), and still counted records detached from the
  set because they kept their publication template. On AMIRA the old sum gave
  559 against the set's 555. The statistics cache moves to `v10`, so no
  label-based figure is served after the upgrade.
- **Asset block:** a page no longer fails when an attached asset has been
  deleted. Its link and caption still render. Page links were passed through
  `escapeUrl` (`rawurlencode`), which turned every link into a 404; they are now
  attribute-escaped paths.
- **Item pages:** the connections block no longer reloads, or loses its facet
  and sort, when the visitor follows an in-page link (skip link, Record
  contents, section anchors). It reloads only when the connection state
  changes. Re-applying the filters already shown adds no history entry.
- **Home stat band:** the DRE Visualizations snapshot is read again. Its site
  scope comes from `current.json` (`scope.siteId`), where the module records it,
  instead of a `siteId` key the artifact never carries.
- **Statistics:** services are reached through the current site. The helper
  plugin manager's deprecated `getServiceLocator()` raised a deprecation on
  every home-page view. Failures are logged through `IntegrationWarning`.
- **Core search fallback:** "View all results" for site pages goes to the page
  browse route instead of a 404.
- **Legacy advanced search** (`/item/search`, `/item-set/search`,
  `/media/search`): redirects to DRE Search through the MVC response and carries
  the full-text query across. Without DRE Search, core's advanced-search form
  renders instead of an empty results page.
- **Hierarchy page:** a grouping whose item set the visitor cannot read is
  titled "[Untitled]" instead of failing.
- **Logo:** a deleted logo asset falls back to the bundled lockup instead of
  rendering `<img src="">`.
- **Value annotations** follow core's site setting: hidden, collapsed or
  expanded, and shown by default when unset. Previously they were hidden unless
  set, and "expanded" was ignored. **Sites that relied on them being hidden by
  default should choose "Hide value annotations" in the site settings.**
- **Item-with-metadata block:** the record page's chrome (contents nav, h2
  sections, copy buttons) no longer appears inside the block, so heading order
  is preserved.
- **Connections:** page size falls back to the global `pagination_per_page`
  setting, as in core. The summary count is pluralised ("1 connection").
- **Navigation:** Ctrl/Shift/Cmd+Enter on a menu link opens a new tab or window
  again.
- **Copy buttons** no longer get stuck on "Copied" after a double click.
  Feedback is announced through a shared status region.
- **Research shortlist:** CSV exports start with a UTF-8 BOM, so Excel shows
  accented titles correctly. Switching citation style with the arrow keys
  updates the saved citation.
- **Print:** the masthead prints in ink, not cream on white. Records keep their
  citation, DOI, permalink and licence on paper.
- **Windows High Contrast (forced colors):** icon-only controls, checkbox state
  and field focus indicators remain visible.

### Changed

- **Accessibility:**
  - Field and checkbox borders meet 3:1 non-text contrast through the new
    `--field-border` token (additive; documented in
    `docs/DESIGN-INTEGRATION.md`). Checkboxes and radios are native controls
    with `accent-color`.
  - The grid/list toggle marks the current view with `aria-pressed` instead of
    disabling it, so keyboard focus is not lost.
  - "Save record" keeps one accessible name, including the record title, and
    shows a check mark when saved.
  - The header shortlist button's name includes its count.
  - The theme toggle no longer reports a contradictory pressed state.
- **HTML-block prose** renders at the container's full width again. The
  narrow measure cap added on 2026-09-07 contradicted the recorded design
  decision (DESIGN.md; T13 in `docs/history/DESIGN-ROADMAP.md`).
- **Record titles** on item, media and item-set pages use the Headline tier
  (`--text-3xl`, 700), as DESIGN.md specifies. Long titles no longer push the
  abstract below the fold.
- **Resource cards** switch to the side-by-side layout based on the card's own
  width (container query), not the viewport. Cards no longer squeeze or
  overflow beside both browse sidebars.
- **Typography:** headings after running text get more space above them, and
  abstracts and HTML-block paragraphs use `text-wrap: pretty`. Global focus
  styles no longer change element corner radii. Asymmetric `20px 0` corners are
  replaced with the radius tokens.
- **Performance:**
  - Masonry (24 KB) loads only where the browser lacks native `display:
    grid-lanes`. The native path previously tested a syntax no browser ships.
  - The shortlist script loads only when the feature is enabled.
  - Cards already on screen are no longer hidden and re-revealed on load.
  - The font preload targets Spectral 800, the weight of every page's banner
    title and h1.
  - The browser targets exclude Opera Mini, KaiOS, UC and QQ (which cannot
    render `color-mix()`): 7.4 KB less CSS.
- Theme scripts share `DREUtils` (`onReady`, `debounce`, `announce`,
  `flashLabel`). The drawer's labels moved from inline global constants to data
  attributes.

### Removed

- The unused `ContrastColor` view helper, the `window.DRETheme` global, the
  tooltip component, the dead client-side connection search, and about 4 KB of
  CSS for markup the theme no longer renders (27 fewer `!important`).
- `docs/RELEASE-*.md`: release notes now live in this changelog. Historical
  audits, roadmaps and reviews moved to `docs/history/`.

### Development

- `npm run verify` runs the CI contract locally. `npm test` now includes the
  browser suite. `npm version` keeps `theme.ini`, CITATION, the CSS header and
  this changelog in step.
- New tests:
  - rendered template regressions (`tests/TemplateFixesTest.php`)
  - negative fixtures for every custom lint
  - non-text contrast assertions
  - browser tests for fragment navigation, toggle focus and per-engine Masonry
    loading
- CI:
  - pins and verifies the Omeka S release by SHA-256
  - caches Playwright browsers
  - warns when Omeka S has a newer release
  - Dependabot groups action updates and drops the composer entry

## [2.32.0] - 2026-10-05

Relationship correctness, research tools, navigation improvements, and a build
toolchain without the vulnerable Gulp dependency chain. Builds on 2.31.1.

### Added

- **Server-rendered connections** that work as ordinary GET forms and links.
  Title searches cover all connected records with literal substring matching.
  Shareable `lr_property`, `lr_q` and `lr_page` state preserves Omeka's compound
  relationship filters; legacy `resource_property` and `page` links still work,
  including browser Back after an enhanced request. Facets and sorting refine
  the current page. Failed requests keep the results and offer retry or
  full-page continuation; stale requests cannot replace newer results.
- **Record contents** linking to stable section anchors. Repeated metadata
  blocks get distinct IDs; optional copy buttons preserve the URL's query state.
  Metadata language filtering and value rendering are unchanged.
- **Research shortlist** (General Settings → *Research shortlist*, on by
  default): up to 200 records saved on the current browser origin, with remove,
  clear, Undo clear, and Markdown/CSV/JSON export. A record saved from browse
  gains citation/download details once visited. Undo merges with later saves; at
  the limit, remaining records can be restored after making room. Storage
  failures keep an in-memory list and ask the reader to export before leaving.
  The shortlist is a working bibliography, not a citation service: it reuses
  DRE-SEO citation/download output where available, does not synchronise between
  devices or accounts, and is removed by clearing browser/site data. CSV exports
  neutralise spreadsheet formula prefixes; stored URLs are restricted to the
  site's origin.

### Changed

- Navigation supports configured depth, active branches, hidden pages and
  external targets, and is usable before JavaScript initialises. Drawer mode
  follows actual menu overflow, survives mobile resizing and restores visible
  focus at desktop widths.
- Core search has unique disclosure/input IDs, keyboard dismissal and a working
  GET fallback when DRESearch is unavailable.
- Native embeds and Mirador can appear together. The Mirador module decides
  whether a usable manifest exists, including external manifests without
  attached media. Empty viewer output produces no empty application region;
  failed optional integrations leave recovery information and rate-limited
  diagnostics.
- `ConnectionPage` uses Omeka 4.2.1's subject-values query builder with its
  site/ACL predicates and visibility filters, projects distinct selector rows,
  pages distinct record IDs and hydrates only the bounded page through Omeka's
  API. (The isolated SQLite test's 1,002 visible item edges yield three selector
  rows, and a one-record page hydrates one record — query cardinality, not
  production latency. Third-party adapters that modify the builder need their
  own integration testing.)
- Hierarchy groupings and authorised item sets are read in batches of 100.
  Cycles, orphans and unavailable sets stay renderable; identical subtree counts
  are reused.
- Visualisation statistics snapshots must match the requested site scope
  exactly, otherwise the site-filtered API fallback runs. The cache version
  changed so old scope assumptions are not reused. Stale-on-error behaviour and
  retry backoff are unchanged.
- Core search and hierarchy cards share `ResourceCardData`. Browse grids stay
  readable if Masonry is missing or fails, reuse one instance per grid, and
  relayout after images load.
- Development audits and browser configurations are excluded from the install
  archive. GitHub Actions use verified immutable commit pins.

### Security

- Gulp, gulp-sass and gulp-postcss are replaced by `scripts/build-css.mjs`,
  which calls Sass and PostCSS directly and uses Node's filesystem watcher. This
  resolves the eight high-severity `braces` audit findings
  (GHSA-vfj7-8cjw-p6xm). Compiled CSS, browser targets, the version header and
  the npm build/watch commands are unchanged; a failed compilation leaves the
  last good CSS intact and watch mode recovers after source errors.
- Compatible lockfile security updates.

### Upgrade and validation notes

- Browser fixtures render the actual theme partials with local assets and never
  contact the production database. CI covers Chromium, Firefox and WebKit, and
  PHP 8.1, 8.3 and 8.5; the Omeka integration tests load Omeka's bootstrap
  compatibility overrides. See
  [TESTING.md](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/TESTING.md).
- Before a production release: exercise a high-degree item/media relationship,
  compare site counts with membership, and verify an external IIIF manifest and
  a mixed embed/image record with the installed modules. After deployment, run
  the read-only smoke suite and check screen-reader navigation by hand. Local
  fixtures do not establish production MySQL timing or physical-device results.

## [2.31.1] - 2026-09-22

The first published release of the 2.31 line (2.31.0 was tagged but never
published; 2.31.1 also makes the local browser fixtures resolve the colour theme
before first paint). Reliability, accessibility and performance across browsing,
metadata, hierarchy pages and optional module integrations.

### Fixed

- Browse grids stay readable when JavaScript or Masonry fails; layout choices
  stay in step with history and pagination.
- Value annotations are keyboard accessible; submenu Escape and consumed install
  prompts behave correctly; custom brand colours meet contrast requirements.
- Missing media, private hierarchy sets and malformed query parameters are
  handled safely; linked resources paginate with bounded server queries.

### Changed

- Reusable manifest, citation, connection, hierarchy and card helpers.
  Hierarchy reads and counts are cached; the last good statistics are kept
  during upstream outages.
- sharp updated; release validation requires the packaged tag to pass the full
  CI suite.
- Rendered PHP regression tests and deterministic Chromium, Firefox and WebKit
  accessibility/browser checks.

Install the attached `DRE-theme.zip`; it includes compiled assets and does not
require Node.js.

## [2.30.3] - 2026-09-07

### Changed

- The global reduced-motion override is replaced by component-specific
  behaviour: immediate drawer/disclosure changes, stationary card/button
  feedback, reduced Masonry movement, and preserved colour/focus cues.
- Standalone statistics no longer hydrate the full template catalogue: exact
  public item-set titles are resolved and those mappings reused for 24 hours.

### Added

- A read-only deployment snapshot health check, release-data preservation
  instructions, and reproducible responsive/keyboard/accessibility audit
  scripts.

Live 2.30.2 with Search 1.21.1 passed all 18 smoke tests before this release;
the new local assets passed six light/dark viewport and text-zoom cases. Install
the complete theme archive. See
[release deployment](https://github.com/AM-Digital-Research-Environment/DRE-theme/blob/master/docs/RELEASE-DEPLOYMENT.md)
for preserving visualisation data when updating modules.

## [2.30.2] - 2026-09-07

Packages the reviewed reliability, accessibility and layout improvements.

### Changed

- Interior mastheads are simpler: the site title wraps without truncation and
  gives the page heading priority.
- Editorial paragraph and list width is bounded for easier reading.
- Cached collection labels are independent of the visitor's language.
- Homepage totals use DRESearch 1.21.0 public corpus definitions, with explicit
  public site scope and standalone fallbacks.
- Live smoke readiness checks are stronger and keep failed requests,
  screenshots and traces.

### Upgrade

Install **DRE-theme.zip**, **DRESearch.zip 1.21.0** and **DreVisualizations.zip
2.28.3** from their release assets. Install the complete Search module package,
including Composer vendor files and every hashed JavaScript/CSS chunk. Preserve
the Visualizations `asset/data` when replacing module code, then run
**Regenerate now**; theme statistics refresh within one hour. The coordinated
module releases add compact mobile search controls, much smaller header assets,
stale-autocomplete protection, visible dashboard recovery states and consistent
corpus membership rules. New release versions change public asset URLs, which
invalidates older cached bundles.

All 18 live smoke tests passed after snapshot regeneration; the frontend changes
were also checked in local compiled fixtures at mobile and desktop widths.

## Earlier releases

Versions before 2.30.2 are documented in
[GitHub Releases](https://github.com/AM-Digital-Research-Environment/DRE-theme/releases).

[Unreleased]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.72.0...HEAD
[2.72.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.71.0...v2.72.0
[2.71.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.70.0...v2.71.0
[2.70.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.69.0...v2.70.0
[2.69.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.68.0...v2.69.0
[2.68.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.67.1...v2.68.0
[2.67.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.67.0...v2.67.1
[2.67.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.66.0...v2.67.0
[2.66.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.65.0...v2.66.0
[2.65.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.64.1...v2.65.0
[2.64.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.64.0...v2.64.1
[2.64.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.63.0...v2.64.0
[2.63.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.62.0...v2.63.0
[2.62.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.61.0...v2.62.0
[2.61.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.60.0...v2.61.0
[2.60.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.59.0...v2.60.0
[2.59.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.58.0...v2.59.0
[2.58.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.57.1...v2.58.0
[2.57.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.57.0...v2.57.1
[2.57.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.56.0...v2.57.0
[2.56.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.55.0...v2.56.0
[2.55.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.54.0...v2.55.0
[2.54.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.53.0...v2.54.0
[2.53.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.52.0...v2.53.0
[2.52.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.51.0...v2.52.0
[2.51.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.50.1...v2.51.0
[2.50.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.50.0...v2.50.1
[2.50.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.49.0...v2.50.0
[2.49.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.48.0...v2.49.0
[2.48.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.47.1...v2.48.0
[2.47.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.47.0...v2.47.1
[2.47.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.46.0...v2.47.0
[2.46.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.45.0...v2.46.0
[2.45.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.44.1...v2.45.0
[2.44.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.44.0...v2.44.1
[2.44.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.43.0...v2.44.0
[2.43.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.42.0...v2.43.0
[2.42.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.41.0...v2.42.0
[2.41.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.40.0...v2.41.0
[2.40.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.39.0...v2.40.0
[2.39.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.38.3...v2.39.0
[2.38.3]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.38.2...v2.38.3
[2.38.2]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.38.1...v2.38.2
[2.38.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.38.0...v2.38.1
[2.38.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.37.2...v2.38.0
[2.37.2]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.37.1...v2.37.2
[2.37.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.37.0...v2.37.1
[2.37.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.36.0...v2.37.0
[2.36.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.35.4...v2.36.0
[2.35.4]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.35.3...v2.35.4
[2.35.3]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.35.2...v2.35.3
[2.35.2]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.35.1...v2.35.2
[2.35.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.35.0...v2.35.1
[2.35.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.34.0...v2.35.0
[2.34.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.33.4...v2.34.0
[2.33.4]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.33.3...v2.33.4
[2.33.3]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.33.2...v2.33.3
[2.33.2]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.33.1...v2.33.2
[2.33.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.33.0...v2.33.1
[2.33.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.32.0...v2.33.0
[2.32.0]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.31.1...v2.32.0
[2.31.1]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.30.3...v2.31.1
[2.30.3]: https://github.com/AM-Digital-Research-Environment/DRE-theme/compare/v2.30.2...v2.30.3
[2.30.2]: https://github.com/AM-Digital-Research-Environment/DRE-theme/releases/tag/v2.30.2
