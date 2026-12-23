<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/support/ThemeView.php';
$failures = []; $checks = 0;
$view = new ThemeTestView();
$view->callbacks['ResourceTags'] = fn() => '';
$resource = new ThemeTestResource('<Record>');
$attachment = new class($resource) {
    public function __construct(public $record) {}
    public function item() { return $this->record; }
    public function media() { return null; }
    public function caption(): string { return '<p>Curated caption</p>'; }
};
foreach (['file'] as $block) {
    foreach (['file_name', 'item_title', 'none'] as $option) {
        $view->showTitleOption = $option;
        $html = $view->render('common/block-layout/' . $block, ['attachments' => [$attachment], 'showTitleOption' => $option]);
        $doc = new DOMDocument(); @$doc->loadHTML($html);
        $xpath = new DOMXPath($doc);
        dre_check($failures, $checks, "$block renders a no-media item ($option)", $xpath->query('//div[contains(@class,"caption")]')->length === 1);
        dre_check($failures, $checks, "$block balances its wrappers ($option)", substr_count($html, '<div') === substr_count($html, '</div>'));
    }
    $attachment->record = null;
    $html = $view->render('common/block-layout/' . $block, ['attachments' => [$attachment], 'showTitleOption' => 'file_name']);
    dre_check($failures, $checks, "$block skips removed attachments cleanly", !str_contains($html, 'Curated caption'));
    $attachment->record = $resource;
}

$resource->values = [
    'dcterms:bibliographicCitation' => [new ThemeTestValue('<script>citation</script>')],
    'dcterms:license' => [new ThemeTestValue('', 'resource', new ThemeTestResource('CC BY', 2)), new ThemeTestValue('Additional terms')],
    'bibo:doi' => [new ThemeTestValue('10.1234/example')],
];
$html = $view->render('common/record-apparatus', ['resource' => $resource]);
dre_check($failures, $checks, 'curated citation is escaped in actual output', str_contains($html, '&lt;script&gt;citation&lt;/script&gt;'));
dre_check($failures, $checks, 'all license values render with readable linked titles', str_contains($html, 'CC BY') && str_contains($html, 'Additional terms') && str_contains($html, '/item/2'));
dre_check($failures, $checks, 'DOI and canonical permalink are usable links', str_contains($html, 'href="https://doi.org/10.1234/example"') && str_contains($html, 'href="https://example.test/s/a/item/1"'));
// The rail once printed `https://…/item/10297` where the licence should read
// "CC-BY-NC-SA-4.0": Omeka's ValueRepresentation casts a linked value to the
// linked record's URL. A value that behaves that way must still read as a title.
$castsToUrl = new class('', 'resource', new ThemeTestResource('CC-BY-NC-SA-4.0', 10297)) extends ThemeTestValue {
    public function __toString(): string { return $this->linked->url(); }
};
$licences = $resource->values['dcterms:license'];
$resource->values['dcterms:license'] = [$castsToUrl];
$html = $view->render('common/record-apparatus', ['resource' => $resource]);
dre_check($failures, $checks, 'a linked licence reads as its title, never as the URL its value casts to',
    str_contains($html, '>CC-BY-NC-SA-4.0<') && !str_contains($html, '>/s/a/item/10297<'));
$resource->values['dcterms:license'] = $licences;
$resource->values['bibo:doi'] = [new ThemeTestValue('doi:10.1234/prefixed')];
$html = $view->render('common/record-apparatus', ['resource' => $resource]);
dre_check($failures, $checks, 'a DOI entered with a doi: prefix is a doi.org link', str_contains($html, 'href="https://doi.org/10.1234/prefixed"'));
$resource->values['bibo:doi'] = [new ThemeTestValue('10.1234/example')];
$html = $view->render('common/record-apparatus', ['resource' => $resource]);
$view->callbacks['dreCitation'] = fn() => ['styles' => ['apa' => ['label' => 'APA', 'html' => '<em>Generated</em>']], 'defaultStyle' => 'apa', 'citable' => false];
$html = $view->render('common/record-apparatus', ['resource' => $resource]);
dre_check($failures, $checks, 'authority uses honest labels', str_contains($html, 'This record') && str_contains($html, 'Copy link'));
dre_check($failures, $checks, 'one style has no tablist or dangling tab reference', !str_contains($html, 'role="tab') && !str_contains($html, 'aria-labelledby="record-cite-1-tab-'));
// DRE-SEO 0.11+: an authority record cited as a database entry is offered as a citation.
$view->callbacks['dreCitation'] = fn() => ['styles' => ['chicago' => ['label' => 'Chicago', 'html' => '“Aas, Norbert.” Person record. AMIRA.']], 'defaultStyle' => 'chicago', 'citable' => false, 'citeAs' => 'entry'];
$html = $view->render('common/record-apparatus', ['resource' => $resource]);
dre_check($failures, $checks, 'an entry citation is offered as a citation, with the link as its own action',
    str_contains($html, 'Cite this record') && str_contains($html, 'Copy citation')
    && substr_count($html, 'Copy link') === 1 && str_contains($html, 'data-copy-exact'));
dre_check($failures, $checks, 'the entry copy fallback is the citation text', str_contains($html, 'data-copy-text="“Aas, Norbert.” Person record. AMIRA."') || str_contains(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'data-copy-text="“Aas, Norbert.” Person record. AMIRA."'));
$view->callbacks['dreCitation'] = fn() => ['styles' => ['apa' => ['label' => 'APA', 'html' => '<em>Generated</em>']], 'defaultStyle' => 'apa', 'citable' => false];
// "Save record" joins "Copy link" in the apparatus's one action row.
$save = $view->render('common/shortlist-button', ['resource' => $resource, 'detail' => true, 'placement' => 'rail']);
$doc = new DOMDocument(); @$doc->loadHTML($view->render('common/record-apparatus', ['resource' => $resource, 'saveButton' => $save]));
$actions = (new DOMXPath($doc))->query('//div[@class="record-apparatus__actions"]/button');
dre_check($failures, $checks, 'the apparatus action row holds Copy link and the rail Save button',
    $actions->length === 2 && str_contains($actions->item(0)->getAttribute('class'), 'record-apparatus__copy')
    && $actions->item(1)->getAttribute('class') === 'shortlist-save shortlist-save--rail');
dre_check($failures, $checks, 'each apparatus action starts hidden for its own script to reveal',
    $actions->item(0)->hasAttribute('hidden') && $actions->item(1)->hasAttribute('hidden'));
dre_check($failures, $checks, 'an unknown Save placement adds no modifier class',
    str_contains($view->render('common/shortlist-button', ['resource' => $resource, 'placement' => 'x" onclick="y']), 'class="shortlist-save" hidden'));
$view->callbacks['dreCitation'] = function () { throw new RuntimeException('module unavailable'); };
dre_check($failures, $checks, 'module failures retain curated citation', str_contains($view->render('common/record-apparatus', ['resource' => $resource]), '&lt;script&gt;citation'));
unset($view->callbacks['dreCitation']);

// --- DRE Linked Data (issue #11) ---------------------------------------------
// The module is optional: absent, older (0.2.0: uri + downloads), current
// (0.3.0: + page, sameAs), empty for a non-public record, or failing.
$rdfRow = fn(DOMXPath $xp, string $label) => $xp->query('//div[contains(@class,"record-apparatus__row")][dt[normalize-space(.)="' . $label . '"]]/dd')->item(0);
$apparatusDom = function () use ($view, $resource): array {
    $html = $view->render('common/record-apparatus', ['resource' => $resource]);
    $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
    return [$html, new DOMXPath($doc)];
};

[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'without the module the permanent link is the page URL',
    ($rdfRow($xp, 'Permanent link')?->getElementsByTagName('a')->item(0)?->getAttribute('href')) === 'https://example.test/s/a/item/1');
dre_check($failures, $checks, 'without the module there is no linked-data or same-as row',
    !$rdfRow($xp, 'Linked data') && !$rdfRow($xp, 'Same as') && !str_contains($html, 'type="text/turtle"'));
dre_check($failures, $checks, 'the permanent link has its own copy button, hidden until record.js reveals it',
    $xp->query('//button[@data-copy-exact][@data-copy-text="https://example.test/s/a/item/1"][@hidden]')->length === 1);

$base = 'https://data.example.test/resource/1';
$downloads020 = [
    ['label' => 'Turtle', 'type' => 'text/turtle', 'url' => $base . '.ttl'],
    ['label' => 'N-Triples', 'type' => 'application/n-triples', 'url' => $base . '.nt'],
    ['label' => 'JSON-LD', 'type' => 'application/ld+json', 'url' => $base . '.jsonld'],
];
$view->callbacks['dreLinkedData'] = fn() => ['uri' => $base, 'downloads' => $downloads020];
[$html, $xp] = $apparatusDom();
$permanent = $rdfRow($xp, 'Permanent link');
dre_check($failures, $checks, 'with the module (0.2.0) the permanent link is the persistent URI',
    $permanent?->getElementsByTagName('a')->item(0)?->getAttribute('href') === $base
    && !str_contains($permanent?->textContent ?? '', '/s/a/item/1'));
dre_check($failures, $checks, 'the copy fallback and the "Copy link" action carry the URI, not the page URL',
    str_contains($html, 'data-copy-text="&lt;script&gt;citation&lt;/script&gt;"')
    && $xp->query('//button[@data-copy-exact][@data-copy-text="' . $base . '"]')->length === 1);
dre_check($failures, $checks, 'the shortlist still stores the page URL',
    $xp->query('//section[@data-shortlist-record-url="https://example.test/s/a/item/1"]')->length === 1);
$links = $rdfRow($xp, 'Linked data')?->getElementsByTagName('a');
dre_check($failures, $checks, 'the RDF documents are listed in order, followable, typed and without download',
    $links && $links->length === 3
    && $links->item(0)->textContent === 'Turtle' && $links->item(0)->getAttribute('type') === 'text/turtle'
    && $links->item(2)->getAttribute('href') === $base . '.jsonld'
    && !$links->item(0)->hasAttribute('download') && !$links->item(1)->hasAttribute('download') && !$links->item(2)->hasAttribute('download'));
dre_check($failures, $checks, '0.2.0 sends no sameAs, and no same-as row renders', !$rdfRow($xp, 'Same as'));

// 0.3.0: page and sameAs; a later release may append formats.
$view->callbacks['dreLinkedData'] = fn() => [
    'uri' => $base,
    'page' => 'https://data.example.test/s/a/item/1',
    'sameAs' => ['http://www.wikidata.org/entity/Q42', 'https://d-nb.info/gnd/118540238', 'https://doi.org/10.1234/example', 'https://sws.geonames.org/2950159/', 'https://unknown.example.org/x/1', 'not a url', 42],
    'downloads' => array_merge($downloads020, [['label' => 'RDF/XML', 'type' => 'application/rdf+xml', 'url' => $base . '.rdf'], ['label' => 'Broken', 'url' => 'javascript:alert(1)']]),
];
[$html, $xp] = $apparatusDom();
$links = $rdfRow($xp, 'Linked data')?->getElementsByTagName('a');
dre_check($failures, $checks, 'formats a later release appends render too; unusable entries do not',
    $links?->length === 4 && $links->item(3)->textContent === 'RDF/XML' && !str_contains($html, 'javascript:'));
$same = $rdfRow($xp, 'Same as');
$sameText = preg_replace('/\s+/', ' ', trim($same?->textContent ?? ''));
dre_check($failures, $checks, 'sameAs renders as external links labelled by register, with their identifiers',
    $same && $same->getElementsByTagName('a')->item(0)?->getAttribute('href') === 'http://www.wikidata.org/entity/Q42'
    && str_contains($sameText, 'Wikidata Q42') && str_contains($sameText, 'GND 118540238')
    && str_contains($sameText, 'GeoNames 2950159') && str_contains($sameText, 'unknown.example.org'), $sameText);
dre_check($failures, $checks, 'a DOI already in its own row is not repeated under Same as, and junk IRIs are dropped',
    !str_contains($sameText, 'DOI') && $same->getElementsByTagName('a')->length === 4);
dre_check($failures, $checks, 'the identifiers sit next to the permanent link',
    strpos($html, '>Permanent link<') < strpos($html, '>Linked data<') && strpos($html, '>Same as<') < strpos($html, '>Licence of the material<'));

// A citation that already ends in the URI (DRE-SEO 0.13): the row would only repeat it.
$view->callbacks['dreCitation'] = fn() => ['styles' => ['chicago' => ['label' => 'Chicago', 'html' => '“Museu Afro-Digital.” Project record. AMIRA. <a href="' . $base . '">' . $base . '</a>.']], 'defaultStyle' => 'chicago', 'citable' => true];
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'a citation that shows the URI drops the permanent link row, and "Copy link" still hands it over',
    !$rdfRow($xp, 'Permanent link') && $rdfRow($xp, 'Linked data')
    && $xp->query('//div[contains(@class,"record-apparatus__actions")]/button[@data-copy-exact][@data-copy-text="' . $base . '"]')->length === 1
    && $xp->query('//button[contains(@class,"record-apparatus__copy-value")]')->length === 0);

// An authority record: "Copy link" copies the URI, so the row needs no second button.
$view->callbacks['dreCitation'] = fn() => ['styles' => ['apa' => ['label' => 'APA', 'html' => '<em>Generated</em>']], 'defaultStyle' => 'apa', 'citable' => false];
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'an authority record copies the persistent URI and shows it once',
    $xp->query('//button[contains(@class,"record-apparatus__copy")][@data-copy-text="' . $base . '"]')->length === 1
    && $xp->query('//button[@data-copy-exact]')->length === 0);
unset($view->callbacks['dreCitation']);

$view->callbacks['dreLinkedData'] = fn() => [];
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'a record the module does not publish keeps the page URL and gains nothing',
    $xp->query('//button[@data-copy-exact][@data-copy-text="https://example.test/s/a/item/1"]')->length === 1 && !$rdfRow($xp, 'Linked data'));
$view->callbacks['dreLinkedData'] = function () { throw new RuntimeException('module unavailable'); };
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'a failing module degrades to the page URL',
    str_contains($html, 'href="https://example.test/s/a/item/1"') && !$rdfRow($xp, 'Linked data'));
$view->callbacks['dreLinkedData'] = fn() => ['uri' => 'ftp://nope', 'downloads' => $downloads020];
dre_check($failures, $checks, 'a malformed URI is ignored entirely', $view->RecordLinkedData($resource) === []);

// Item-set and media pages: the compact block.
$view->callbacks['dreLinkedData'] = fn() => ['uri' => $base, 'downloads' => $downloads020, 'sameAs' => ['https://orcid.org/0000-0002-1825-0097']];
$html = $view->render('common/record-linked-data', ['resource' => $resource]);
$doc = new DOMDocument(); @$doc->loadHTML($html); $xp = new DOMXPath($doc);
dre_check($failures, $checks, 'the compact block shows the URI with a copy button, the formats and sameAs',
    $xp->query('//section[@class="record-linked-data"]/h2[.="Linked data"]')->length === 1
    && $xp->query('//button[@data-copy-exact][@data-copy-text="' . $base . '"]')->length === 1
    && $rdfRow($xp, 'Formats')?->getElementsByTagName('a')->length === 3
    && str_contains($rdfRow($xp, 'Same as')?->textContent ?? '', 'ORCID'));
unset($view->callbacks['dreLinkedData']);
dre_check($failures, $checks, 'without the module the compact block renders nothing',
    trim($view->render('common/record-linked-data', ['resource' => $resource])) === '');
$view->callbacks['dreLinkedData'] = fn() => [];
dre_check($failures, $checks, 'for an unpublished record the compact block renders nothing',
    trim($view->render('common/record-linked-data', ['resource' => $resource])) === '');
unset($view->callbacks['dreLinkedData']);

dre_check($failures, $checks, 'registers are named, with the identifier they hold',
    OmekaTheme\Helper\RecordLinkedData::register('https://viaf.org/viaf/12345/') === ['label' => 'VIAF', 'id' => '12345']
    && OmekaTheme\Helper\RecordLinkedData::register('http://id.loc.gov/authorities/subjects/sh85001531') === ['label' => 'Library of Congress', 'id' => 'sh85001531']
    && OmekaTheme\Helper\RecordLinkedData::register('https://doi.org/10.5281/zenodo.1') === ['label' => 'DOI', 'id' => '10.5281/zenodo.1']
    && OmekaTheme\Helper\RecordLinkedData::register('https://ror.org/0234wmv40') === ['label' => 'ROR', 'id' => '0234wmv40']);

// --- Register marks -----------------------------------------------------------
// A reconciled identifier carries its register's mark; an unknown host none.
$marks = $view->plugin('RecordIdentifiers');
dre_check($failures, $checks, 'known registers have a mark, unknown hosts none',
    str_contains($marks->markFor('https://orcid.org/0000-0002-1825-0097'), 'identifier-icon')
    && str_contains($marks->markFor('https://openalex.org/A5023888391'), 'identifier-icon--openalex')
    && str_contains($marks->markFor('https://viaf.org/viaf/12345/'), 'identifier-icon--generic')
    && $marks->markFor('https://unknown.example.org/x/1') === '' && $marks->icon('') === '');
$person = new ThemeTestResource('Vierke, Ulf', 7);
$person->values['bibo:doi'] = [new ThemeTestValue('https://doi.org/10.1234/example', 'uri')];
$html = $view->render('common/record-apparatus', ['resource' => $person]);
dre_check($failures, $checks, 'the rail DOI carries the DOI mark',
    (bool) preg_match('~<a href="https://doi.org/10.1234/example" class="record-apparatus__marked"><svg class="identifier-icon"~', $html));

// --- Access-rights gloss (issue #10, work package 1d) ------------------------
class GlossValue extends ThemeTestValue
{
    public function __construct(string $text, public bool $public = true, public string $language = '') { parent::__construct($text); }
    public function isPublic(): bool { return $this->public; }
    public function lang(): string { return $this->language; }
}
$publicRight = new ThemeTestResource('Public', 5837);
$publicRight->values['dcterms:description'] = [
    new GlossValue('Curators: check with legal first.', false),
    new GlossValue('The description is public; the material may still be restricted.'),
];
$groupRight = new ThemeTestResource('Group', 5838);
$resource->values['dcterms:accessRights'] = [new ThemeTestValue('', 'resource:item', $publicRight)];
[$html, $xp] = $apparatusDom();
$rights = $rdfRow($xp, 'Access rights');
dre_check($failures, $checks, 'the rail glosses an access-rights term with its public description',
    $rights && str_contains($rights->textContent, 'Public')
    && $xp->query('//span[@class="record-apparatus__gloss"][.="The description is public; the material may still be restricted."]')->length === 1
    && !str_contains($html, 'Curators'));
dre_check($failures, $checks, 'a glossed row is stacked, not right-aligned',
    str_contains($rights->parentNode->getAttribute('class'), 'record-apparatus__row--block'));
$resource->values['dcterms:accessRights'] = [new ThemeTestValue('', 'resource:item', $groupRight), new ThemeTestValue('Restricted to the project')];
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'no description, no gloss', !str_contains($html, 'record-apparatus__gloss'));
dre_check($failures, $checks, 'the gloss prefers the reader\'s language',
    (function () use ($view) {
        $right = new ThemeTestResource('Public', 9);
        $right->values['dcterms:description'] = [new GlossValue('Öffentlich: nur die Beschreibung.', true, 'de'), new GlossValue('Public: the description only.', true, 'en')];
        $value = new ThemeTestValue('', 'resource:item', $right);
        return $view->ValueGloss($value, 'en') === 'Public: the description only.' && $view->ValueGloss($value) === 'Öffentlich: nur die Beschreibung.'
            && $view->ValueGloss(new ThemeTestValue('Public')) === '';
    })());
// On a site filtering values by locale the rail glosses in the page language
// (fr in the stub view), as the metadata beside it does.
$frenchRight = new ThemeTestResource('Public', 5839);
$frenchRight->values['dcterms:description'] = [new GlossValue('Öffentlich: nur die Beschreibung.', true, 'de'), new GlossValue('Public : la description seulement.', true, 'fr')];
$resource->values['dcterms:accessRights'] = [new ThemeTestValue('', 'resource:item', $frenchRight)];
$view->settings['filter_locale_values'] = true;
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'on a locale-filtered site the rail glosses in the page language',
    $xp->query('//span[@class="record-apparatus__gloss"][.="Public : la description seulement."]')->length === 1, $html);
unset($view->settings['filter_locale_values']);
unset($resource->values['dcterms:accessRights']);

// --- Site access notice (the ICDL bibliography) --------------------------------
// A per-site theme setting, empty by default: unset, the rail gains nothing.
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'without an access notice the rail has no Access row', !$rdfRow($xp, 'Access'));
$view->themeSettings['record_access_notice'] = "  This media content is not freely available. Please contact us to request access. <b>\n";
[$html, $xp] = $apparatusDom();
$noticeRow = $rdfRow($xp, 'Access');
dre_check($failures, $checks, 'a site\'s access notice is a stacked Access row in the citation panel, trimmed and escaped',
    $noticeRow && trim($noticeRow->textContent) === 'This media content is not freely available. Please contact us to request access. <b>'
    && str_contains($noticeRow->parentNode->getAttribute('class'), 'record-apparatus__row--block')
    && $xp->query('//section[contains(@class,"record-apparatus")]//dl[contains(@class,"record-apparatus__rows")]/div/dt[.="Access"]')->length === 1
    && !str_contains($html, 'request access. <b>'));
$view->themeSettings['record_access_notice'] = '   ';
[$html, $xp] = $apparatusDom();
dre_check($failures, $checks, 'a blank access notice shows nothing', !$rdfRow($xp, 'Access'));
unset($view->themeSettings['record_access_notice']);

// The metadata glosses the same value, and an untagged value inherits the page language.
class ValuesTestResource extends ThemeTestResource
{
    public function linkPretty(...$args): string { return '<a href="' . $this->url() . '">' . htmlspecialchars($this->displayTitle()) . '</a>'; }
}
class ValuesTestValue extends ThemeTestValue
{
    public function __construct(string $text, string $kind = 'literal', ?ThemeTestResource $linked = null, public string $language = '') { parent::__construct($text, $kind, $linked); }
    public function lang() { return $this->language; }
    public function valueAnnotation() { return null; }
    public function isPublic() { return true; }
    public function asHtml(...$args) { return htmlspecialchars($this->text); }
}
$glossedRight = new ValuesTestResource('Public', 5837);
$glossedRight->values['dcterms:description'] = [new GlossValue('The description is public; the material may still be restricted.')];
$property = new class { public function label() { return 'Property'; } };
$values = [
    'dcterms:description' => ['property' => $property, 'alternate_label' => '', 'values' => [new ValuesTestValue('Untagged text'), new ValuesTestValue('Tagged text', 'literal', null, 'en')]],
    'dcterms:accessRights' => ['property' => $property, 'alternate_label' => '', 'values' => [new ValuesTestValue('', 'resource:item', $glossedRight)]],
];
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Values', 8698), 'values' => $values]);
dre_check($failures, $checks, 'an untagged value carries no empty lang attribute', !str_contains($html, 'lang=""') && str_contains($html, 'Untagged text'));
dre_check($failures, $checks, 'a tagged value keeps its lang attribute', str_contains($html, 'lang="en"'));
dre_check($failures, $checks, 'the metadata glosses an access-rights term',
    str_contains($html, '<span class="value-gloss">The description is public; the material may still be restricted.</span>'), $html);

// A URI value naming a Wikidata entity carries the Wikidata mark, named; the
// Wikidata identifier keeps its one decorative mark; other URIs carry none.
class UriTestValue extends ValuesTestValue
{
    public function __construct(private string $href, string $label) { parent::__construct($label, 'uri'); }
    public function uri(): string { return $this->href; }
    public function asHtml(...$args) { return '<a class="uri-value-link" href="' . htmlspecialchars($this->href) . '">' . htmlspecialchars($this->text) . '</a>'; }
}
$values = [
    'dcterms:publisher' => ['property' => $property, 'alternate_label' => '', 'values' => [new UriTestValue('http://www.wikidata.org/entity/Q912887', 'Cambridge University Press')]],
    'marcrel:pup' => ['property' => $property, 'alternate_label' => '', 'values' => [new UriTestValue('https://www.wikidata.org/wiki/Q350', 'Cambridge')]],
    'dcterms:language' => ['property' => $property, 'alternate_label' => '', 'values' => [new UriTestValue('https://www.wikidata.org/wiki/Property:P31', 'instance of'), new UriTestValue('https://d-nb.info/gnd/118540238', 'Goethe')]],
    'dcterms:identifier' => ['property' => $property, 'alternate_label' => '', 'values' => [new UriTestValue('http://www.wikidata.org/entity/Q52819', 'Q52819')]],
];
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Chapter', 52819), 'values' => $values]);
$named = '<svg class="identifier-icon identifier-icon--wikidata" viewBox="120 45 810 500" role="img" aria-label="Wikidata entity" focusable="false"><title>Wikidata entity</title>';
dre_check($failures, $checks, 'a URI value naming a Wikidata entity carries the named Wikidata mark before its link',
    str_contains($html, $named . '<path') && substr_count($html, $named) === 2
    && str_contains($html, '</svg><a class="uri-value-link" href="http://www.wikidata.org/entity/Q912887">Cambridge University Press</a>')
    && str_contains($html, '</svg><a class="uri-value-link" href="https://www.wikidata.org/wiki/Q350">Cambridge</a>'), $html);
dre_check($failures, $checks, 'a Wikidata identifier keeps its single decorative mark',
    substr_count($html, 'identifier-icon--wikidata') === 3
    && str_contains($html, 'aria-hidden="true" focusable="false"><path fill="#990000"') && preg_match_all('~<svg~', $html) === 3, $html);
dre_check($failures, $checks, 'a property page or another register\'s URI carries no Wikidata mark',
    (bool) preg_match('~<span class="value-content"><a class="uri-value-link" href="https://www.wikidata.org/wiki/Property:P31">~', $html)
    && (bool) preg_match('~<span class="value-content"><a class="uri-value-link" href="https://d-nb.info/gnd/118540238">~', $html), $html);

// A long full text renders its opening and a link to the rest (issue #14).
$preview = $view->FullTextPreview(str_repeat('word ', 300));
dre_check($failures, $checks, 'a short full text renders whole', !$preview['truncated'] && $preview['preview'] === str_repeat('word ', 300));
$long = "Première ligne\n" . str_repeat('mot ', 4000) . 'fin';
$preview = $view->FullTextPreview($long);
dre_check($failures, $checks, 'a long full text is cut back to a word boundary',
    $preview['truncated'] && mb_strlen($preview['preview']) <= 2000
    && str_starts_with($preview['preview'], "Première ligne\nmot") && str_ends_with($preview['preview'], 'mot'), $preview['preview']);
// Formatted in the process locale: "4,003", "4 003" or, under POSIX, "4003".
dre_check($failures, $checks, 'the word count covers the whole text', (bool) preg_match('/^4\D{0,3}003$/u', $preview['words']), $preview['words']);
class FullTextValue extends ValuesTestValue
{
    public function value() { return $this->text; }
}
$view->callbacks['url'] = fn(string $route, array $params = []) => '/api/' . $params['resource'] . '/' . $params['id'];
$view->assets = [];
$values = [
    'bibo:content' => ['property' => $property, 'alternate_label' => '', 'values' => [new FullTextValue('<b>' . $long)]],
];
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Thesis', 41980), 'values' => $values]);
dre_check($failures, $checks, 'the record carries the opening of a long full text, escaped',
    str_contains($html, 'data-term="bibo:content" data-index="0">&lt;b&gt;Première ligne') && !str_contains($html, 'mot fin'), $html);
dre_check($failures, $checks, 'the full text loads from the record\'s API representation',
    str_contains($html, 'href="/api/items/41980" rel="nofollow"') && str_contains($html, 'data-fulltext-load')
    && in_array('/themes/dre/asset/js/dist/fulltext.min.js', $view->assets, true));
dre_check($failures, $checks, 'a public full text loads from the API', !str_contains($html, 'data-fulltext-source'));
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Thesis', 41980), 'values' => $values, 'recordChrome' => false]);
dre_check($failures, $checks, 'an embedded record renders the full text whole', str_contains($html, 'mot fin') && !str_contains($html, 'data-fulltext-load'));
// The API never reads the sign-in session, so a private text loads from the page.
class PrivateFullTextValue extends FullTextValue
{
    public function isPublic() { return false; }
}
$values['bibo:content']['values'] = [new PrivateFullTextValue($long)];
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Thesis', 41980), 'values' => $values]);
preg_match('/id="([^"]+-text-0)"/', $html, $textId);
dre_check($failures, $checks, 'a private full text loads from the record page, not the API',
    isset($textId[1]) && str_contains($html, 'href="/s/a/item/41980?full-text=1#' . $textId[1] . '"')
    && str_contains($html, 'data-fulltext-source="page"') && !str_contains($html, 'mot fin'), $html);
// SectionPrefix counts renders per request: the page fetched with ?full-text=1
// renders once, as the record did, but this process has rendered it before.
$view->query = ['full-text' => '1'];
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Thesis', 41980), 'values' => $values]);
dre_check($failures, $checks, '?full-text=1 renders the text whole under the opening\'s id',
    isset($textId[1]) && preg_match('/id="record-41980(-\d+)?-fulltext-text-0"[^>]*>Première ligne/', $html) && str_contains($html, 'mot fin')
    && !str_contains($html, 'data-fulltext-load'), $html);
$view->query = [];

// A Cluster Chronicle (template 34): its series and number read as one row,
// and its AI-written abstract says so in the open, from `dre:generatedBy`.
class NumberValue extends ValuesTestValue
{
    public function value() { return $this->text; }
}
class GeneratedValue extends ValuesTestValue
{
    public function __construct(string $text, private object $note) { parent::__construct($text); }
    public function valueAnnotation() { return $this->note; }
}
$model = new ValuesTestResource('Claude Haiku 5.5', 50107);
$note = new class($model) {
    public function __construct(private object $model) {}
    public function value(string $term, array $options = []) { return $term === 'dre:generatedBy' ? [new ThemeTestValue('', 'resource:item', $this->model)] : []; }
    public function values() { return ['dre:generatedBy' => []]; }
    public function displayValues() { return '<p>Generated by</p>'; }
};
$series = new ValuesTestResource('Cluster Chronicles', 50106);
$values = [
    'dcterms:abstract' => ['property' => $property, 'alternate_label' => '', 'values' => [new GeneratedValue('Kabaji introduces a model.', $note)]],
    'dcterms:isPartOf' => ['property' => $property, 'alternate_label' => 'Series', 'values' => [new ValuesTestValue('', 'resource:item', $series)]],
    'bibo:number' => ['property' => $property, 'alternate_label' => 'Number in series', 'values' => [new NumberValue('4')]],
];
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Chronicle', 50109), 'values' => $values]);
dre_check($failures, $checks, 'a numbered work reads "Series: Cluster Chronicles no. 4" on one row',
    str_contains($html, '>Cluster Chronicles</a> <span class="value-series-number">no. 4</span>')
    && !str_contains($html, 'Number in series'), $html);
dre_check($failures, $checks, 'a machine-generated value names its model in the open',
    (bool) preg_match('#<span class="value-provenance"><span class="value-provenance__flag">Machine-generated</span>\s*by <a href="[^"]*50107">Claude Haiku 5\.5</a></span>#', $html), $html);
$view->settings['show_value_annotations'] = '';
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Chronicle', 50109), 'values' => $values]);
dre_check($failures, $checks, 'the machine-generated notice stays when annotations are hidden',
    str_contains($html, 'Machine-generated') && !str_contains($html, '<p>Generated by</p>'), $html);
unset($view->settings['show_value_annotations']);
$view->translations = ['Series' => 'Série'];
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Chronicle', 50109), 'values' => $values]);
dre_check($failures, $checks, 'a label set in the resource template is translated',
    str_contains($html, 'Série') && !preg_match('#<dt[^>]*>\s*Series\b#', $html), $html);
$html = $view->render('common/value-annotation-resource-values', ['values' => ['dcterms:isPartOf' => $values['dcterms:isPartOf']]]);
dre_check($failures, $checks, 'so is a label in an annotation popover', str_contains($html, '<dt>Série</dt>'), $html);
$view->translations = [];
// Two series, or a number with no linked series: both rows render as they are.
$values['dcterms:isPartOf']['values'][] = new ValuesTestValue('', 'resource:item', new ValuesTestResource('Another series', 7));
$html = $view->render('common/resource-values', ['resource' => new ThemeTestResource('Chronicle', 50109), 'values' => $values]);
dre_check($failures, $checks, 'an ambiguous series keeps its number on its own row',
    !str_contains($html, 'value-series-number') && str_contains($html, 'Number in series'), $html);

// The breadcrumb shows DRE SEO's trail, the one its BreadcrumbList states (issue #14).
$crumbs = new ThemeTestView();
$crumbs->callbacks['dreBreadcrumb'] = fn($resource) => [
    ['name' => 'AMIRA', 'url' => 'https://example.test/s/a/page/home'],
    ['name' => 'Publications & <reports>', 'url' => 'https://example.test/s/a/item-set/29918'],
    ['name' => $resource->displayTitle(), 'url' => 'https://example.test/s/a/item/41980'],
];
$html = $crumbs->render('common/breadcrumb', ['resource' => new ThemeTestResource('Das Archiv als Heimat', 41980)]);
dre_check($failures, $checks, 'the breadcrumb links home and the item set, and marks the record current',
    str_contains($html, '<nav class="breadcrumb-trail" aria-label="Breadcrumb">')
    && str_contains($html, 'href="https://example.test/s/a/page/home">Home</a>')
    && str_contains($html, 'href="https://example.test/s/a/item-set/29918" title="Publications &amp; &lt;reports&gt;">Publications &amp; &lt;reports&gt;</a>')
    && str_contains($html, 'aria-current="page" title="Das Archiv als Heimat">Das Archiv als Heimat</span>')
    && !str_contains($html, 'href="https://example.test/s/a/item/41980"'), $html);
$crumbs->callbacks['dreBreadcrumb'] = fn() => null;
$crumbs->callbacks['currentSite'] = fn() => new class {
    public function title() { return 'AMIRA'; }
    public function siteUrl() { return '/s/a'; }
};
$html = $crumbs->render('common/breadcrumb', ['resource' => new ThemeTestResource('A record', 7)]);
dre_check($failures, $checks, 'without a trail from DRE SEO the record sits under the home page',
    substr_count($html, '<li') === 2 && str_contains($html, 'href="/s/a">Home</a>') && str_contains($html, 'aria-current="page"'), $html);
unset($crumbs->callbacks['dreBreadcrumb']);
$crumbs->callbacks['currentSite'] = fn() => null;
dre_check($failures, $checks, 'outside a site the breadcrumb renders nothing',
    trim($crumbs->render('common/breadcrumb', ['resource' => new ThemeTestResource('A record', 7)])) === '');

$view->settings = ['filter_locale_values' => true, 'browse_heading_property_term' => 'dcterms:title', 'browse_body_property_term' => 'dcterms:description'];
$view->callbacks['thumbnail'] = function () { throw new RuntimeException('thumbnail work was not requested'); };
$card = $view->ResourceCardData($resource, ['showThumbnail' => false, 'showBody' => false]);
dre_check($failures, $checks, 'disabled card components perform no thumbnail work', $card['thumbnail'] === '' && $card['body'] === null);
dre_check($failures, $checks, 'custom card heading respects the locale filter', end($resource->options)[1]['lang'] === ['fr', '']);
dre_report('Rendering', $failures, $checks);
