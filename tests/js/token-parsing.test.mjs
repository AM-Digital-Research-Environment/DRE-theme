/**
 * The token scripts' Sass reading, on the two shapes that broke it: an include
 * whose argument nests parentheses (`am-panel-tokens(var(--surface))`, which
 * dropped every --panel-* token from the fallback files) and a `//` comment
 * that names a glob (`asset/img/*.svg`, which the comment stripper took for an
 * unclosed block comment, blinding the lint to the rest of the file).
 */
import test from 'node:test';
import assert from 'node:assert/strict';
import {mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {basename, join, resolve, sep} from 'node:path';

import {collectMixins, declarations} from '../../scripts/lib/scss-blocks.mjs';
import {runRules} from '../../scripts/lib/token-rules.mjs';

const REPO = resolve(import.meta.dirname, '..', '..');
const table = JSON.parse(readFileSync(join(REPO, 'asset', 'css', 'dre-tokens-fallback.json'), 'utf8'));

test('an include whose argument nests parentheses is expanded', () => {
    const mixins = collectMixins('@mixin panel($bg) {\n  --panel-bg: #{$bg};\n}\n');
    const out = declarations('\n  --a: 1;\n  @include panel(color-mix(in oklab, var(--surface) 90%, white));\n', mixins);
    assert.equal(out.get('--panel-bg'), 'color-mix(in oklab, var(--surface) 90%, white)');
    assert.equal(out.get('--a'), '1');
});

test('the generated fallback table carries the panel tokens in both modes', () => {
    for (const mode of ['light', 'dark']) {
        for (const token of ['--panel-bg', '--panel-border', '--panel-shadow']) {
            assert.ok(token in table[mode], `${token} missing from the ${mode} table`);
        }
    }
});

test('a line comment naming a glob does not hide the rest of the file from the lint', (t) => {
    const root = mkdtempSync(join(tmpdir(), 'dre-parsing-test-'));
    t.after(() => {
        assert.ok(resolve(root).startsWith(resolve(tmpdir()) + sep));
        assert.ok(basename(root).startsWith('dre-parsing-test-'));
        rmSync(root, {recursive: true, force: true});
    });
    mkdirSync(join(root, 'css'));
    writeFileSync(join(root, 'css', 'seed.scss'),
        '// icons: see asset/img/*.svg\n.a {\n  padding: 0.35rem;\n}\n/* a real\n   block */ .b { margin: 0.35rem; }\n');
    const findings = runRules({root, dirs: ['css'], extensions: ['.scss'], table, rules: {hex: false}})
        .filter((f) => f.rule === 'spacing')
        .map((f) => f.line);
    assert.deepEqual(findings, [3, 6], 'Both seeded values are linted: the comment closes at its line end.');
});
