#!/usr/bin/env node
/**
 * Design-token contract lint — encodes the anti-patterns from DESIGN.md §8/§9
 * so they cannot quietly regress.
 *
 *   node scripts/check-design-tokens.mjs        (also: npm run lint:tokens)
 *   node scripts/check-design-tokens.mjs --root <dir>
 *       Lint another tree laid out like this repository (asset/sass,
 *       asset/css/dre-tokens-fallback.json, scripts/design-token-allowlist.txt).
 *       Used by tests/js/tokens-negative.test.mjs to prove a seeded violation
 *       fails; DRE_TOKENS_ROOT=<dir> does the same.
 *
 * The RULES live in scripts/lib/token-rules.mjs and are shared verbatim with
 * DRE-Visualizations, DRESearch and DRE-LinkedData (`npm run vendor:lint`
 * copies them out).
 * Before that, all three repos had their own script, each claiming to mirror
 * this one and none of them doing so — the dashboards enforced off-scale spacing
 * and radius that the theme did not, this file measured contrast that no module
 * did, and the search client had no rem check at all. This file is now just the
 * theme's CONFIG plus the one check only the theme can perform.
 *
 * The contrast assertion stays here because it needs the OKLCH source: it parses
 * the literals out of _colors.scss and computes the ratios, so DESIGN.md's
 * accessibility claim is measured on every build rather than restated by hand.
 * (The previous 60% L --muted was 3.9:1 in light — i.e. the claim was untrue.)
 *
 * Exit code 1 on any finding; prints file:line for each.
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { themeRoot } from './lib/files.mjs';
import { blockBody, collectMixins, declarations, stripComments } from './lib/scss-blocks.mjs';
import { parseOklch, contrastRatio, contrastRatioResolved } from './lib/contrast.mjs';
import { runRules, report } from './lib/token-rules.mjs';

/** `--root <dir>` / `--root=<dir>` / DRE_TOKENS_ROOT, else this repository. */
let ROOT;
try {
  ROOT = themeRoot(process.argv.slice(2), { env: 'DRE_TOKENS_ROOT' });
} catch (error) {
  console.error(`check-design-tokens: ${error.message}`);
  process.exit(2);
}
const SASS = join(ROOT, 'asset', 'sass');
const ALLOWLIST = join(ROOT, 'scripts', 'design-token-allowlist.txt');
const table = JSON.parse(readFileSync(join(ROOT, 'asset', 'css', 'dre-tokens-fallback.json'), 'utf8'));
const updateAllowlist = process.argv.includes('--update-allowlist');

// Rules the theme is exempt from BY DESIGN — as opposed to the ratchet below,
// which is work not yet done.
const BASE_RULES = {
    // The theme AUTHORS the tokens, so its own token partials are the one place
    // raw colour and raw scale values belong.
    hex: {
      allow: [
        'asset/sass/abstracts/variables/_colors.scss', // the palette itself
        'asset/sass/abstracts/variables/_tokens.scss', // shadow inks
        'asset/sass/abstracts/mixins/_mixins.scss', // URL-encoded SVG data URIs (%23000 masks)
        'asset/sass/components/blocks/timeline/_timeline.scss', // TimelineJS's permanently-light widget
        'asset/sass/base/elements/_body.scss',
        'asset/sass/base/_theme.scss',
        'asset/sass/utilities/_print.scss', // paper is true white; ink is ink
        'asset/sass/generic/_normalize.scss', // vendored
      ],
    },
    stripe: {
      allow: [
        'asset/sass/components/linked-resources/_linked-resources.scss', // CSS chevron caret
        'asset/sass/components/navigation/_navigation.scss', // CSS chevron caret
      ],
    },
    // The scale definitions themselves, plus the vendored reset.
    fontSize: { allow: ['asset/sass/abstracts/variables/', 'asset/sass/generic/_normalize.scss'] },
    spacing: { allow: ['asset/sass/abstracts/variables/', 'asset/sass/generic/_normalize.scss'] },
    radius: { allow: ['asset/sass/abstracts/variables/'] },
    leading: { allow: ['asset/sass/abstracts/variables/', 'asset/sass/generic/_normalize.scss'] },
    zindex: { allow: ['asset/sass/abstracts/variables/_tokens.scss'] },
    media: { allow: ['asset/sass/abstracts/variables/_breakpoints.scss'] },
    pxGeometry: { allow: ['asset/sass/abstracts/variables/'] },
  // The theme's own fallbacks are the generated table's source, so checking
  // them against it would be circular.
  fallback: false,
};

const SCAN = { root: ROOT, dirs: ['asset/sass'], extensions: ['.scss'], table };

// ==========================================================================
// The ratchet — scripts/design-token-allowlist.txt
//
// The px-geometry rule used to name three files, one of which —
// abstracts/variables/_layout.scss — had been DELETED when its contents became
// tokens. So it guarded two files, while the component layer held 95 px
// geometry declarations on an inherited 5px sub-grid living alongside the 4pt
// scale, concentrated in exactly the components a researcher touches.
//
// Every rule now runs over the WHOLE tree, and what has not been converted yet
// is written down, per rule per file, in the allowlist, with how many
// findings that file has. The list is the backlog: shrinking it is the unit of
// work, and nothing new can be added to the tree without either being on-scale
// or being recorded.
//
// The count is the ratchet's teeth. A per-file exemption let an allow-listed
// file gain any number of new violations unseen; now a file that exceeds its
// count fails with every finding in it listed, and a file that has improved
// fails until the baseline is lowered to match, so the list cannot go slack.
// (The shared parseAllowlist() in token-rules.mjs stays per file: the modules
// use it, and this format is the theme's own.)
//
//   node scripts/check-design-tokens.mjs --update-allowlist
//
// regenerates it from the current state — use after a conversion pass, and read
// the diff: lines and counts should only ever go down.
// ==========================================================================

/** `rule  path  count` lines → Map("rule path" → count). */
function parseRatchet(text) {
  const out = new Map();
  for (const raw of text.split(/\r?\n/)) {
    const line = raw.replace(/#.*$/, '').trim();
    if (!line) continue;
    const [rule, path, count, ...extra] = line.split(/\s+/);
    if (!rule || !path || !/^\d+$/.test(count ?? '') || extra.length) {
      throw new Error(`scripts/design-token-allowlist.txt: expected "rule  path  count", got "${line}"`);
    }
    out.set(`${rule} ${path}`, Number(count));
  }
  return out;
}

/** Findings grouped by "rule path". */
function groupFindings(list) {
  const groups = new Map();
  for (const f of list) {
    const key = `${f.rule} ${f.file}`;
    if (!groups.has(key)) groups.set(key, []);
    groups.get(key).push(f);
  }
  return groups;
}

const all = runRules({ ...SCAN, rules: BASE_RULES });

if (updateAllowlist) {
  const groups = groupFindings(all);
  const byRule = new Map();
  for (const [key, list] of groups) {
    const [rule, file] = key.split(' ');
    if (!byRule.has(rule)) byRule.set(rule, []);
    byRule.get(rule).push([file, list.length]);
  }
  const out = [
    `# GENERATED baseline for scripts/check-design-tokens.mjs — the RATCHET.`,
    `#`,
    `# Each line allows one rule in one file up to a COUNT of findings. This is a`,
    `# backlog, not a set of exemptions: every finding is a conversion someone`,
    `# still owes. Lines and counts should only ever go DOWN. Regenerate with`,
    `# --update-allowlist after a pass, and check the diff — a new line or a`,
    `# higher count means new drift got in.`,
    `#`,
    `# Rules exempt by design (the theme authors the scales) live in the script.`,
    '',
  ];
  for (const rule of [...byRule.keys()].sort()) {
    const files = byRule.get(rule).sort(([a], [b]) => (a < b ? -1 : a > b ? 1 : 0));
    const total = files.reduce((n, [, c]) => n + c, 0);
    out.push(`# ${rule} — ${files.length} file(s), ${total} finding(s)`);
    const width = Math.max(...files.map(([f]) => f.length));
    for (const [file, count] of files) out.push(`${rule}  ${file.padEnd(width)}  ${count}`);
    out.push('');
  }
  writeFileSync(ALLOWLIST, out.join('\n'));
  console.log(`Wrote ${groups.size} allowlist entr(ies), ${all.length} finding(s), to scripts/design-token-allowlist.txt`);
  process.exit(0);
}

const ratchet = parseRatchet(readFileSync(ALLOWLIST, 'utf8'));
const findings = [];
for (const [key, list] of groupFindings(all)) {
  const allowed = ratchet.get(key) ?? 0;
  if (list.length > allowed) {
    // Which of a file's findings is the new one cannot be told apart; list them all.
    if (allowed > 0) {
      findings.push(`${key.split(' ')[1]}  [${key.split(' ')[0]}] ${list.length} finding(s), the baseline allows ${allowed}:`);
    }
    findings.push(...list);
  }
}
for (const [key, allowed] of ratchet) {
  const found = groupFindings(all).get(key)?.length ?? 0;
  if (found < allowed) {
    findings.push(`${key.split(' ')[1]}  [${key.split(' ')[0]}] now has ${found} finding(s), the baseline says ${allowed}: `
      + 'run `node scripts/check-design-tokens.mjs --update-allowlist` to lower it');
  }
}

// ==========================================================================
// Contrast assertion — the one check only the theme can make.
// ==========================================================================

// Comments stripped first, as gen-token-fallbacks.mjs does: the file names its
// own selectors in prose, and brace matching from a comment finds the wrong block.
const colorsSrc = stripComments(readFileSync(join(SASS, 'abstracts', 'variables', '_colors.scss'), 'utf8'));

// The block parser gen-token-fallbacks.mjs uses, `@include`s expanded in place,
// so a token a mode takes from a mixin is seen here exactly as in the table.
const MIXINS = collectMixins(colorsSrc);
const tokensOf = (opener) => declarations(blockBody(colorsSrc, opener), MIXINS);

/** name → `oklch(…)` literal, for the hand-authored declarations in a block. */
function oklchTokens(opener) {
  return new Map([...tokensOf(opener)].filter(([, value]) => /^oklch\([^)]*\)$/.test(value)));
}

const AA = 4.5;

const light = oklchTokens('@mixin am-light-theme');
const dark = oklchTokens('@mixin am-dark-theme');
const boldLight = oklchTokens('body[data-brand="bold"]');
const boldDark = oklchTokens('@mixin am-masthead-bold-dark');

// Every ink is checked against every surface it can legitimately land on. The
// quiet tiers are held to the same 4.5:1 — the point of the audit fix.
const INKS = ['--ink-strong', '--ink', '--ink-light', '--ink-subtle', '--muted'];
const SURFACES = ['--surface', '--surface-raised', '--surface-sunken', '--background'];

function checkPairs(modeName, tokens, inks, surfaces) {
  // A ground that is renamed or no longer a literal must not quietly take every
  // pair on it out of the check.
  const grounds = surfaces.filter((surfName) => {
    if (tokens.get(surfName)) return true;
    findings.push(
      `_colors.scss  ${modeName}: ${surfName} is not a hand-authored oklch() literal — contrast on it cannot be asserted`
    );
    return false;
  });
  for (const inkName of inks) {
    const ink = tokens.get(inkName);
    if (!ink) {
      findings.push(
        `_colors.scss  ${modeName}: ${inkName} is not a hand-authored oklch() literal — contrast cannot be asserted`
      );
      continue;
    }
    for (const surfName of grounds) {
      const surf = tokens.get(surfName);
      const ratio = contrastRatio(parseOklch(ink), parseOklch(surf));
      if (ratio < AA) {
        findings.push(
          `_colors.scss  ${modeName}: ${inkName} on ${surfName} is ${ratio.toFixed(2)}:1 — below AA (${AA}:1)`
        );
      }
    }
  }
}

checkPairs('light', light, INKS, SURFACES);
checkPairs('dark', dark, INKS, SURFACES);

// The footer band is its own ground in both modes.
checkPairs('light footer', light, ['--footer-text', '--footer-text-muted'], ['--footer-surface', '--footer-surface-alt']);
checkPairs('dark footer', dark, ['--footer-text', '--footer-text-muted'], ['--footer-surface', '--footer-surface-alt']);

// Brand presence C paints TWO masthead grounds of its own — the band and the
// sunken catalogue column — and since 2.24 it is the default, so this is the
// masthead nearly every visitor sees. Its type must clear AA on both, or the
// default treatment would be the one that fails the contract. --numeral is in
// the ink list because the catalogue's figures are its content, not decoration;
// --masthead-rule is deliberately absent (a 3px rule is non-text, WCAG 1.4.11).
const BOLD_INKS = ['--masthead-ink', '--masthead-ink-soft', '--numeral'];
const BOLD_GROUNDS = ['--masthead-bg', '--masthead-sunken'];
checkPairs('brand=bold light', boldLight, BOLD_INKS, BOLD_GROUNDS);
checkPairs('brand=bold dark', boldDark, BOLD_INKS, BOLD_GROUNDS);

// ==========================================================================
// Non-text contrast (WCAG 1.4.11) — 3:1 for what identifies a control or its
// state. The text pairs above never covered it, which is how the field border
// shipped at --border-strong: 1.9:1 light, 2.3:1 dark.
//
//   --field-border   the outline of every text field, select and textarea,
//                    on every surface a form can sit on.
//   --focus-color    the keyboard focus outline (and the focused field's
//                    border), against the page and card grounds. --focus-ring
//                    is the translucent halo AROUND that indicator, not the
//                    indicator itself, so it is not held to 3:1.
//
// --focus-color is derived (var(--primary) → color-mix from --primary-base),
// so it is resolved through the colour engine rather than read as a literal.
// The seed is the default; an admin override is a deployment's own claim.
// ==========================================================================
const NON_TEXT = 3;

const seed = /--primary-base\s*:\s*([^;]+);/.exec(colorsSrc)?.[1].trim();
const modeTokens = {
  light: tokensOf('@mixin am-light-theme'),
  dark: tokensOf('@mixin am-dark-theme'),
};

function checkNonText(modeName, tokens, name, grounds) {
  if (!tokens.get(name)) {
    findings.push(`_colors.scss  ${modeName}: ${name} is not declared — non-text contrast cannot be asserted`);
    return;
  }
  const lookup = (n) => (n === '--primary-base' ? seed : tokens.get(n)) ?? null;
  for (const ground of grounds) {
    if (!tokens.get(ground)) {
      findings.push(`_colors.scss  ${modeName}: ${ground} is not declared — ${name} on it cannot be asserted`);
      continue;
    }
    let ratio;
    try {
      ratio = contrastRatioResolved(`var(${name})`, `var(${ground})`, lookup);
    } catch (err) {
      findings.push(`_colors.scss  ${modeName}: ${name} on ${ground} cannot be resolved (${err.message})`);
      continue;
    }
    if (ratio < NON_TEXT) {
      findings.push(
        `_colors.scss  ${modeName}: ${name} on ${ground} is ${ratio.toFixed(2)}:1 — ` +
          `below WCAG 1.4.11 non-text contrast (${NON_TEXT}:1)`
      );
    }
  }
}

for (const [modeName, tokens] of Object.entries(modeTokens)) {
  checkNonText(modeName, tokens, '--field-border', SURFACES);
  checkNonText(modeName, tokens, '--focus-color', ['--background', '--surface', '--surface-raised']);
}

// The masthead's search field, in every brand presence. Its edge is either its
// fill against the band (bold light: a pale field on the dark plate) or, when
// the fill is too close to the band to mark it, its border, which then has to
// clear 3:1 against the band AND the fill. --masthead-field-border shipped at
// 1.6–2.4:1 in balanced, quiet and bold dark before this was asserted.
const mastheads = {
  'balanced light': modeTokens.light,
  'balanced dark': modeTokens.dark,
  'brand=bold light': new Map([...modeTokens.light, ...tokensOf('body[data-brand="bold"]')]),
  'brand=bold dark': new Map([...modeTokens.dark, ...tokensOf('@mixin am-masthead-bold-dark')]),
};
const boldFocus = tokensOf('body[data-brand="bold"] .site-banner');
for (const [modeName, tokens] of Object.entries(mastheads)) {
  // Keyboard focus inside the band, on the band and on the catalogue panel: the
  // page's green on the bold plate shipped at 2.1:1.
  checkNonText(`${modeName} masthead`, modeName.startsWith('brand=bold') ? new Map([...tokens, ...boldFocus]) : tokens,
    '--focus-color', ['--masthead-bg', '--masthead-sunken']);
  const lookup = (n) => (n === '--primary-base' ? seed : tokens.get(n)) ?? null;
  let fill;
  try {
    fill = contrastRatioResolved('var(--masthead-field-bg)', 'var(--masthead-bg)', lookup);
  } catch (err) {
    findings.push(`_colors.scss  ${modeName}: the masthead field cannot be resolved (${err.message})`);
    continue;
  }
  if (fill < NON_TEXT) {
    checkNonText(`${modeName} masthead`, tokens, '--masthead-field-border', ['--masthead-bg', '--masthead-field-bg']);
  }
}

report('Design-token contract (incl. computed WCAG text and non-text contrast, both modes)', findings);
