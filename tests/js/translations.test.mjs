/** The compiled catalogues and the French rules of scripts/lib/po.mjs. */
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

import { REPOSITORY_ROOT } from '../../scripts/lib/files.mjs';
import { FRENCH_PLURALS, checkTranslations, compileMo, coverageProblems, frenchProblems, isCompiled } from '../../scripts/lib/po.mjs';

const HEADER = `msgid ""\nmsgstr ""\n"Content-Type: text/plain; charset=UTF-8\\n"\n"Plural-Forms: ${FRENCH_PLURALS}\\n"\n`;
const PO = `${HEADER}
msgid "Search"
msgstr "Rechercher"

msgid "%s record"
msgid_plural "%s records"
msgstr[0] "%s notice"
msgstr[1] "%s notices"
msgstr[2] "%s notices"
`;
const POT = PO.replace(/^msgstr(\[\d\])? "[^"]+"$/gm, 'msgstr$1 ""');

/** A minimal reader, written from the format rather than from compileMo(). */
function readMo(mo) {
    const at = (table, i) => {
        const offset = mo.readUInt32LE(table) + i * 8;
        const start = mo.readUInt32LE(offset + 4);
        assert.equal(mo[start + mo.readUInt32LE(offset)], 0, 'NUL-terminated');
        return mo.toString('utf8', start, start + mo.readUInt32LE(offset));
    };
    assert.equal(mo.readUInt32LE(0), 0x950412de);
    return Array.from({ length: mo.readUInt32LE(8) }, (_, i) => [at(12, i), at(16, i)]);
}

test('a compiled catalogue holds every translation, sorted by key', () => {
    const entries = readMo(compileMo(PO + '\nmsgid "Untranslated"\nmsgstr ""\n\n#, fuzzy\nmsgid "Doubtful"\nmsgstr "Douteux"\n'));
    assert.deepEqual(entries.map(([key]) => key), ['', '%s record\0%s records', 'Search']);
    assert.equal(entries[1][1], '%s notice\0%s notices\0%s notices');
    assert.equal(entries[2][1], 'Rechercher');
});

test('a stale or missing .mo is reported', () => {
    assert.equal(isCompiled(PO, compileMo(PO)), true);
    assert.equal(isCompiled(PO.replace('Rechercher', 'Chercher'), compileMo(PO)), false);
    assert.equal(isCompiled(PO, null), false);
});

test('an incomplete translation is reported by string', () => {
    assert.deepEqual(coverageProblems(POT, PO, 'fr.po'), []);
    assert.match(coverageProblems(POT, PO.replace('"Rechercher"', '""'), 'fr.po')[0], /"Search" is not fully translated/);
    assert.match(coverageProblems(POT, PO.replace('msgstr[2] "%s notices"\n', ''), 'fr.po')[0], /"%s record" is not fully translated \(3 form/);
    const renamed = coverageProblems(POT, PO.replace('msgid "Search"', 'msgid "Find"'), 'fr.po');
    assert.match(renamed.join('\n'), /"Find" is no longer in template\.pot[\s\S]*"Search" is missing/);
});

test('French keeps core\'s plural rule and French spacing', () => {
    assert.deepEqual(frenchProblems(PO, 'fr.po'), []);
    assert.match(frenchProblems(PO.replace('nplurals=3', 'nplurals=2'), 'fr.po')[0], /Plural-Forms must be core's/);
    const spaced = (text) => frenchProblems(PO.replace('Rechercher', text), 'fr.po').length;
    for (const good of ['Notice\u00a0: %s', '«\u00a0%s\u00a0»', 'Pas de réponse\u202f?', '%s sur %s', 'l’accès']) assert.equal(spaced(good), 0, good);
    for (const bad of ['Notice : %s', 'Notice: %s', '« %s »', 'Pas de réponse ?', 'Pas de réponse?', 'l\'accès']) assert.equal(spaced(bad), 1, bad);
});

test('the committed translations are complete and compiled', () => {
    assert.deepEqual(checkTranslations(join(REPOSITORY_ROOT, 'language')), []);
    assert.match(readFileSync(join(REPOSITORY_ROOT, 'config/theme.ini'), 'utf8'), /^has_translations = true$/m,
        'without it Omeka loads no theme catalogue');
});
