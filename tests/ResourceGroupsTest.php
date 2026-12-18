<?php
/**
 * ResourceGroups — behaviour test, run by a real PHP binary.
 *
 *   php tests/ResourceGroupsTest.php        (also: npm run lint:php)
 *
 * Deliberately dependency-free: plain asserts, no PHPUnit, no composer install.
 * The theme has no PHP dependencies and should not grow one just to be testable
 * — `php tests/*.php` is the whole toolchain.
 *
 * It executes the real class against the live template fixtures, so it covers
 * the map (every property and every term on a sample record is placed, each
 * group's layout is one the template renders) and the matching LOGIC (exact-
 * beats-prefix, ordering, the fallback bucket) together.
 *
 * The shared test bootstrap supplies the minimal AbstractHelper stand-in used
 * by dependency-free suites and turns PHP warnings/deprecations into failures.
 */

namespace {

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../helper/ResourceGroups.php';

use OmekaTheme\Helper\ResourceGroups;

$failures = [];
$checks = 0;

function check(string $what, bool $ok, string $detail = ''): void
{
    global $failures, $checks;
    $checks++;
    if (!$ok) {
        $failures[] = $what . ($detail !== '' ? "\n      {$detail}" : '');
    }
}

// ---------------------------------------------------------------- fixture
$fixturePath = __DIR__ . '/fixtures/research-items-template.json';
$fixture = json_decode((string) file_get_contents($fixturePath), true);
if (!is_array($fixture)) {
    fwrite(STDERR, "Cannot read {$fixturePath} — run `npm run fixtures:refresh`.\n");
    exit(1);
}

// ------------------------------------------------- 1. coverage & placement
$uncovered = [];
foreach ($fixture['template']['properties'] as $property) {
    if (null === ResourceGroups::groupKeyFor($property['term'])) {
        $uncovered[] = $property['term'] . ' ("' . $property['label'] . '")';
    }
}
check(
    'every property on the live "Research Items" template is placed in a named group',
    $uncovered === [],
    $uncovered ? count($uncovered) . ' fall through to "Further details": ' . implode(', ', array_slice($uncovered, 0, 8)) . (count($uncovered) > 8 ? ' …' : '') : ''
);

// The Cluster Chronicles template (34): every role, the series number and who
// a picture depicts land in named groups, not "Further details".
$chronicles = json_decode((string) file_get_contents(__DIR__ . '/fixtures/cluster-chronicles-template.json'), true);
$uncovered = [];
foreach ($chronicles['template']['properties'] ?? [] as $property) {
    if (null === ResourceGroups::groupKeyFor($property['term'])) {
        $uncovered[] = $property['term'] . ' ("' . $property['label'] . '")';
    }
}
check(
    'every property on the live "Cluster Chronicles" template is placed in a named group',
    ($chronicles['template']['propertyCount'] ?? 0) > 0 && $uncovered === [],
    implode(', ', $uncovered)
);
// A publication template (14, Book chapter): the ERef/EPub sync's records carry
// marcrel:pup, a place, which the marcrel: prefix would otherwise file under
// the people.
$publication = json_decode((string) file_get_contents(__DIR__ . '/fixtures/publication-template.json'), true);
$uncovered = [];
foreach ($publication['template']['properties'] ?? [] as $property) {
    if (null === ResourceGroups::groupKeyFor($property['term'])) {
        $uncovered[] = $property['term'] . ' ("' . $property['label'] . '")';
    }
}
check(
    'every property on the live "Book chapter" publication template is placed in a named group',
    ($publication['template']['propertyCount'] ?? 0) > 0 && $uncovered === [],
    implode(', ', $uncovered)
);
// A real record of each template: every term it carries is placed.
foreach (['Research Items' => $fixture, 'Cluster Chronicles' => $chronicles, 'publication' => $publication] as $label => $data) {
    $sample = $data['sampleItem'] ?? [];
    $unplaced = array_values(array_filter($sample['terms'] ?? [], fn ($term) => null === ResourceGroups::groupKeyFor($term)));
    check(
        "every term on the sample {$label} record is placed in a named group",
        !empty($sample['terms']) && $unplaced === [],
        'item ' . ($sample['id'] ?? '?') . ' carries ' . implode(', ', $unplaced)
    );
}

// Each group declares a layout common/resource-values.phtml can render.
$badLayouts = [];
foreach (ResourceGroups::groups() as $group) {
    if (!in_array($group['layout'], [ResourceGroups::LAYOUT_PROSE, ResourceGroups::LAYOUT_CHIPS, ResourceGroups::LAYOUT_ROWS], true)) {
        $badLayouts[] = $group['key'] . ' (' . $group['layout'] . ')';
    }
}
check("every group's layout is prose, chips or rows", $badLayouts === [], implode(', ', $badLayouts));

check('the series number groups with its series', ResourceGroups::groupKeyFor('bibo:number') === 'origins');
check('who a picture depicts groups with the people', ResourceGroups::groupKeyFor('foaf:depicts') === 'people');

// The placements docs/history/AUDIT.md §A5 actually depends on.
$mustLandIn = [
    'marcrel:aut' => 'people',
    'dcterms:creator' => 'people',
    'dcterms:abstract' => 'abstract',
    'dcterms:subject' => 'subjects',
    'frapo:isFundedBy' => 'origins',
    'marcrel:pup' => 'origins',
    'geo:lat' => 'origins',
    'dcterms:mediator' => 'rights',
    'dcterms:license' => 'rights',
    'dre:id' => 'identifiers',
    'fabio:hasURL' => 'identifiers',
    'bibo:content' => 'fulltext',
];
foreach ($mustLandIn as $term => $expected) {
    $actual = ResourceGroups::groupKeyFor($term);
    check(
        "{$term} groups as \"{$expected}\"",
        $actual === $expected,
        'got "' . ($actual ?? 'Further details') . '"'
    );
}

// A role the map does not name must still be swept up by the marcrel prefix —
// that is the whole point of the prefix rule.
check(
    'an unnamed marcrel role is still swept into "People & roles"',
    ResourceGroups::groupKeyFor('marcrel:vdg') === 'people',
    'got "' . (ResourceGroups::groupKeyFor('marcrel:vdg') ?? 'Further details') . '"'
);

// A term from no known vocabulary must fall through, not be swallowed.
check(
    'an unknown term falls through to the fallback rather than being hidden',
    ResourceGroups::groupKeyFor('acme:somethingNew') === null
);

// ------------------------------------------------------- 2. grouping logic
//
// Exercise __invoke() with a stand-in for Omeka's value map. Only the array
// shape matters: the helper partitions the map and never touches the values.
$view = new class {
    public function plugin($name)
    {
        // The only plugin ResourceGroups asks for is `translate`.
        return static fn($string) => $string;
    }
};

$helper = new ResourceGroups();
$helper->setView($view);

// Deliberately in a hostile order: identifiers first, author last — the
// database order that produced the "Omeka data dump" the redesign replaces.
$values = [];
foreach (['dre:id', 'dcterms:identifier', 'dcterms:format', 'dcterms:subject',
          'acme:unknown', 'dcterms:abstract', 'marcrel:sng', 'marcrel:aut'] as $term) {
    $values[$term] = ['property' => null, 'alternate_label' => null, 'values' => ['x']];
}

$result = $helper($values);
$keys = array_column($result, 'key');

check(
    'the abstract leads the record, whatever order the database returned',
    ($keys[0] ?? null) === 'abstract',
    'group order was: ' . implode(' → ', $keys)
);
check(
    'identifiers come after subjects and people',
    array_search('identifiers', $keys, true) > array_search('people', $keys, true)
        && array_search('identifiers', $keys, true) > array_search('subjects', $keys, true),
    'group order was: ' . implode(' → ', $keys)
);
check(
    'the unknown term is kept, in the "Further details" bucket',
    ($keys[count($keys) - 1] ?? null) === 'other'
        && isset($result[count($result) - 1]['values']['acme:unknown'])
);

// The full text can run to 200 KB: it must trail every metadata group,
// "Further details" included, or it buries them.
$withText = $values + ['bibo:content' => ['property' => null, 'alternate_label' => null, 'values' => ['x']],
    'dcterms:description' => ['property' => null, 'alternate_label' => null, 'values' => ['x']]];
$textKeys = array_column($helper($withText), 'key');
check(
    'the full text trails every metadata group, after "Further details"',
    end($textKeys) === 'fulltext' && $textKeys[count($textKeys) - 2] === 'other'
        && array_search('description', $textKeys, true) < array_search('subjects', $textKeys, true),
    'group order was: ' . implode(' → ', $textKeys)
);

$people = null;
foreach ($result as $group) {
    if ($group['key'] === 'people') { $people = $group; }
}
check(
    'a named role outranks a prefix-swept one inside its group',
    $people !== null && array_key_first($people['values']) === 'marcrel:aut',
    $people ? 'order was: ' . implode(', ', array_keys($people['values'])) : 'no people group'
);

// A publication's citation details read as one run — title, type, container,
// publisher, place, date, pages — with its language and audience after them.
$origins = [];
foreach ($helper(array_fill_keys(['dcterms:audience', 'dcterms:language', 'bibo:pages', 'dcterms:issued',
    'marcrel:pup', 'dcterms:publisher', 'dcterms:isPartOf', 'dcterms:type', 'dcterms:relation'],
    ['property' => null, 'alternate_label' => null, 'values' => ['x']])) as $group) {
    if ($group['key'] === 'origins') { $origins = array_keys($group['values']); }
}
check(
    'language and audience follow the citation details, before related records',
    $origins === ['dcterms:type', 'dcterms:isPartOf', 'dcterms:publisher', 'marcrel:pup', 'dcterms:issued',
        'bibo:pages', 'dcterms:language', 'dcterms:audience', 'dcterms:relation'],
    'order was: ' . implode(', ', $origins)
);

// No property may be silently lost between input and output.
$emitted = [];
foreach ($result as $group) {
    $emitted = array_merge($emitted, array_keys($group['values']));
}
sort($emitted);
$expected = array_keys($values);
sort($expected);
check(
    'grouping is lossless — every input property is emitted exactly once',
    $emitted === $expected,
    'in: ' . implode(',', $expected) . ' / out: ' . implode(',', $emitted)
);

// ------------------------------------------------------------------ report
if ($failures) {
    fwrite(STDERR, 'ResourceGroups: ' . count($failures) . " failure(s) of {$checks} checks\n\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, '  ✗ ' . $failure . "\n");
    }
    exit(1);
}

echo "ResourceGroups: {$checks} checks passed.\n";

}
