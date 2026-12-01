/**
 * The shared token rules' length checks on module CSS, as DRE Search's audit
 * found them: blind to a Prettier-wrapped var() fallback (so whole files were
 * allowlisted), to two-hyphen logical longhands, and strict about an inset
 * focus ring's negative offset.
 */
import test from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {basename, join, resolve, sep} from 'node:path';

import {runRules} from '../../scripts/lib/token-rules.mjs';

const REPO = resolve(import.meta.dirname, '..', '..');
const table = JSON.parse(readFileSync(join(REPO, 'asset', 'css', 'dre-tokens-fallback.json'), 'utf8'));

/** Lint one seeded stylesheet with only the length rules on. */
function lintCss(t, source) {
    const root = mkdtempSync(join(tmpdir(), 'dre-geometry-test-'));
    t.after(() => {
        assert.ok(resolve(root).startsWith(resolve(tmpdir()) + sep));
        assert.ok(basename(root).startsWith('dre-geometry-test-'));
        rmSync(root, {recursive: true, force: true});
    });
    mkdirSync(join(root, 'css'));
    writeFileSync(join(root, 'css', 'seed.css'), source);
    return runRules({root, dirs: ['css'], extensions: ['.css'], table, rules: {hex: false}})
        .filter((f) => f.rule === 'pxGeometry' || f.rule === 'spacing')
        .map((f) => `${f.rule} ${f.line} ${f.message}`);
}

test('a wrapped var() fallback is not read as active lengths', (t) => {
    const shadow = table.light['--shadow-md'];
    const css = `.a {\n  box-shadow: var(\n    --shadow-md,\n    ${shadow}\n  );\n  padding: 13px;\n}\n`;
    const findings = lintCss(t, css);
    assert.deepEqual(findings, ['pxGeometry 6 px page geometry (use --space-* / --container-*): 13px'],
        'Only the active value after it is linted, on its own line.');
});

test('an inset focus ring may sit two pixels inside its control', (t) => {
    assert.deepEqual(lintCss(t, `.a:focus-visible {\n  outline-offset: -2px;\n}\n`), []);
    assert.equal(lintCss(t, `.a {\n  margin-top: -6px;\n}\n`).length, 1, 'A negative page offset is still geometry.');
});

test('two-hyphen logical longhands are on the spacing scale too', (t) => {
    const findings = lintCss(t, `.a {\n  padding-inline-start: 0.35rem;\n  margin-block-end: var(--space-2, 0.5rem);\n}\n`);
    assert.deepEqual(findings, ['spacing 2 off-scale rem spacing 0.35rem — author from --space-*']);
});
