<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/support/ThemeView.php';
require_once __DIR__ . '/../helper/RecordAccess.php';

use OmekaTheme\Helper\RecordAccess;

$failures = []; $checks = 0;

/** A resource with a class, single-value reads and media, as the helper needs. */
class AccessTestResource extends ThemeTestResource
{
    public ?string $classTerm = null;
    public array $mediaList = [];
    public function resourceClass()
    {
        if ($this->classTerm === null) return null;
        $term = $this->classTerm;
        return new class($term) { public function __construct(private string $t) {} public function term(): string { return $this->t; } };
    }
    public function value(string $term, array $options = [])
    {
        $all = $this->values[$term] ?? [];
        // Core's value() keeps only the listed data types, by exact name.
        if (isset($options['type'])) {
            $types = array_map('strtolower', (array) $options['type']);
            $all = array_values(array_filter($all, fn ($v) => in_array(strtolower($v->type()), $types, true)));
        }
        return ($options['all'] ?? false) ? $all : ($all[0] ?? null);
    }
    public function media(): array { return $this->mediaList; }
}

function access_link(AccessTestResource $target): ThemeTestValue { return new ThemeTestValue('', 'resource:item', $target); }

$view = new ThemeTestView();
$helper = $view->helper('RecordAccess');

$pi = new AccessTestResource('Vierke, Ulf', 414);
$section = new AccessTestResource('Arts & Aesthetics', 1670);
$holder = new AccessTestResource('Iwalewahaus Bayreuth', 1100);
$project = new AccessTestResource('Of Art Worlds', 1790);
$project->classTerm = 'foaf:Project';
$project->values = [
    'dcterms:creator' => [access_link($pi)],
    // The PI is listed as a member too, as on the live projects; six others.
    'foaf:member' => array_merge([access_link($pi)], array_map(fn ($n) => access_link(new AccessTestResource('Researcher, ' . $n, 500 + $n)), range(1, 6))),
    'dcterms:isPartOf' => [access_link($section)],
    'dcterms:temporal' => [new ThemeTestValue('2020-01-01/2023-12-31', 'numeric:interval')],
];

$country = new AccessTestResource('Germany', 8000);
$country->classTerm = 'dcterms:Location';

$record = new AccessTestResource('Painting <untitled>', 8698);
$record->values = [
    'dcterms:isPartOf' => [access_link($project)],
    'dcterms:provenance' => [access_link($holder), access_link($country), new ThemeTestValue('Bayreuth')],
    'dre:collectionUrl' => [new ThemeTestValue('https://collections.uni-bayreuth.de/de/item/1', 'uri')],
    'fabio:hasURL' => [
        new ThemeTestValue('https://www.example.org/archive', 'uri'),
        new ThemeTestValue('https://collections.uni-bayreuth.de/de/item/1', 'uri'),
        // The same copy written another way: scheme, www. and a trailing slash.
        new ThemeTestValue('http://www.collections.uni-bayreuth.de/de/item/1/', 'uri'),
        // A path that differs only in case is another copy; a DOI's is not.
        new ThemeTestValue('https://www.example.org/Archive', 'uri'),
        new ThemeTestValue('http://dx.doi.org/10.1234/ABC', 'uri'),
    ],
    'bibo:doi' => [new ThemeTestValue('10.1234/abc')],
];
$record->mediaList = [new stdClass()];

// --- Scope -----------------------------------------------------------------
$publication = new AccessTestResource('An article', 5);
$journal = new AccessTestResource('A journal', 6);
$journal->classTerm = 'bibo:Journal';
$publication->values = ['dcterms:isPartOf' => [access_link($journal)]];
dre_check($failures, $checks, 'a record whose isPartOf is not a project gets nothing', $helper($publication) === []);
dre_check($failures, $checks, 'a record with no isPartOf gets nothing', $helper(new AccessTestResource()) === []);

$view->themeSettings['access_notices'] = '0';
dre_check($failures, $checks, 'the theme setting switches every notice off', $helper($record) === [] && $helper($project) === []);
unset($view->themeSettings['access_notices']);

// --- A research record -------------------------------------------------------
$access = $helper($record);
dre_check($failures, $checks, 'a record linked to a project is a research record', ($access['kind'] ?? null) === 'record');
dre_check($failures, $checks, 'the project is named and linked', $access['projects'] === [['label' => 'Of Art Worlds', 'href' => '/s/a/item/1790']]);
dre_check($failures, $checks, 'the contact is the project team: its PI', $access['contactSource'] === 'team' && $access['pis'][0]['label'] === 'Vierke, Ulf');
dre_check($failures, $checks, 'and its researchers, the PI not repeated among them',
    count($access['researchers']) === 6 && !in_array('Vierke, Ulf', array_column($access['researchers'], 'label'), true));
dre_check($failures, $checks, 'only a LINKED holding institution, not a place, is named as not the contact', $access['holders'] === ['Iwalewahaus Bayreuth']);
dre_check($failures, $checks, 'the default mailbox is the DRE', $access['email'] === RecordAccess::DEFAULT_EMAIL);
dre_check($failures, $checks, 'a record with media is flagged', $access['hasMedia'] === true);
$labels = array_column($access['links'], 'label', 'href');
dre_check($failures, $checks, 'links are named by the system they lead to, duplicates collapsed',
    $labels === [
        'https://collections.uni-bayreuth.de/de/item/1' => 'Collections@UBT, University of Bayreuth',
        'https://doi.org/10.1234/abc' => 'Publisher’s page (DOI)',
        'https://www.example.org/archive' => 'example.org',
        'https://www.example.org/Archive' => 'example.org',
    ], json_encode($labels));
dre_check($failures, $checks, 'the report mailto carries the record id and permalink',
    str_starts_with($access['reportMailto'], 'mailto:' . RecordAccess::DEFAULT_EMAIL . '?subject=')
    && str_contains(rawurldecode($access['reportMailto']), 'record 8698: Painting <untitled>')
    && str_contains(rawurldecode($access['reportMailto']), 'https://example.test/s/a/item/8698'));

dre_check($failures, $checks, 'the access-request mailto carries the record id and permalink',
    str_starts_with($access['requestMailto'], 'mailto:' . RecordAccess::DEFAULT_EMAIL . '?subject=')
    && str_contains(rawurldecode($access['requestMailto']), 'Access request: record 8698: Painting <untitled>')
    && str_contains(rawurldecode($access['requestMailto']), 'https://example.test/s/a/item/8698'));
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $access]);
dre_check($failures, $checks, 'the DRE address in the panel opens the pre-filled access request',
    str_contains($panel, 'href="' . htmlspecialchars($access['requestMailto'], ENT_QUOTES) . '">' . RecordAccess::DEFAULT_EMAIL . '</a>'));
$view->themeSettings['access_contact_email'] = 'not an address';
dre_check($failures, $checks, 'an invalid mailbox setting falls back to the default', $helper($record)['email'] === RecordAccess::DEFAULT_EMAIL);
$view->themeSettings['access_contact_email'] = 'dre@example.test';
dre_check($failures, $checks, 'a configured mailbox is used', $helper($record)['email'] === 'dre@example.test');
unset($view->themeSettings['access_contact_email']);

// --- Staff pages ---------------------------------------------------------------
dre_check($failures, $checks, 'a PI without fabio:hasURL carries no staff page', !isset($helper($record)['pis'][0]['staffPage']));
$staffUrl = 'https://www.eimas.eu/en/members/academic_staff/ulf_vierke/index.html';
$pi->values['fabio:hasURL'] = [new ThemeTestValue('not a web address'), new ThemeTestValue($staffUrl, 'uri')];
$researcher = $project->values['foaf:member'][1]->linked;
$researcher->values['fabio:hasURL'] = [new ThemeTestValue('https://example.org/researcher', 'uri')];
$access = $helper($record);
dre_check($failures, $checks, 'a PI brings the first web address of their fabio:hasURL as the staff page',
    ($access['pis'][0]['staffPage'] ?? null) === $staffUrl && $access['pis'][0]['href'] === '/s/a/item/414');
dre_check($failures, $checks, 'researchers, who are not listed on records, carry no staff page',
    !in_array(true, array_map(fn ($r) => isset($r['staffPage']), $access['researchers']), true));
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $access]);
dre_check($failures, $checks, 'the panel links the staff page after the PI, named for whose page it is',
    str_contains($panel, '>Vierke, Ulf</a> (<a href="' . $staffUrl . '" aria-label="Staff page of Vierke, Ulf">staff page</a>)'));
$projectPanel = $view->render('common/record-access', ['resource' => $project, 'access' => $helper($project)]);
dre_check($failures, $checks, 'the project panel links the PI staff page too',
    str_contains($projectPanel, '>Vierke, Ulf</a> (<a href="' . $staffUrl . '"'));
unset($pi->values['fabio:hasURL'], $researcher->values['fabio:hasURL']);

// --- Overrides and fallbacks -------------------------------------------------
$archive = new AccessTestResource('International Library of African Music', 37701);
$project->values['dcterms:mediator'] = [access_link($archive)];
$access = $helper($record);
dre_check($failures, $checks, 'dcterms:mediator overrides the PIs', $access['contactSource'] === 'mediator' && $access['contacts'][0]['label'] === 'International Library of African Music');
dre_check($failures, $checks, 'with a mediator the holder is not called "not the contact"', $access['holders'] === []);
unset($project->values['dcterms:mediator']);

$creators = $project->values['dcterms:creator'];
$members = $project->values['foaf:member'];
unset($project->values['dcterms:creator']);
$access = $helper($record);
dre_check($failures, $checks, 'a project with researchers but no PI names its researchers',
    $access['contactSource'] === 'team' && $access['pis'] === [] && count($access['researchers']) === 7);
unset($project->values['foaf:member']);
$access = $helper($record);
dre_check($failures, $checks, 'a project with no team falls back to the DRE', $access['contactSource'] === 'dre' && $access['contacts'] === []);
dre_check($failures, $checks, 'with nobody known, the holder is not called "not the contact"', $access['holders'] === []);
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $access]);
dre_check($failures, $checks, 'with nobody known, the DRE is who to ask and no "No reply?" row repeats it',
    str_contains($panel, 'The Digital Research Environment (DRE)') && !str_contains($panel, 'No reply?'));
$project->values['dcterms:creator'] = $creators;
$project->values['foaf:member'] = $members;

// --- A project ---------------------------------------------------------------
$access = $helper($project);
dre_check($failures, $checks, 'a foaf:Project item gets the project statement', ($access['kind'] ?? null) === 'project');

// --- The access page is looked up once per request ----------------------------
$lookups = 0;
$view->callbacks['currentSite'] = fn() => new class { public function id() { return 1; } };
$view->callbacks['api'] = function () use (&$lookups) {
    return new class($lookups) {
        public function __construct(private int &$count) {}
        public function searchOne(string $resource, array $query) {
            $this->count++;
            return new class { public function getContent() { return new class { public function siteUrl() { return '/s/a/page/access'; } }; } };
        }
    };
};
$memo = new RecordAccess();
$memo->setView($view);
$first = $memo($record);
$memo($record);
$memo($project);
dre_check($failures, $checks, 'the access page is found and queried once, however many records ask',
    $first['accessPageUrl'] === '/s/a/page/access' && $lookups === 1, "lookups: {$lookups}");

// The default slug is the menu's Access & contact page; a site still holding the
// old default `access`, which has no page, falls through to it.
$asked = [];
$view->callbacks['api'] = function () use (&$asked) {
    return new class($asked) {
        public function __construct(private array &$asked) {}
        public function searchOne(string $resource, array $query) {
            $this->asked[] = $query['slug'];
            $slug = $query['slug'];
            return new class($slug) {
                public function __construct(private string $slug) {}
                public function getContent() {
                    return $this->slug === 'access-contact'
                        ? new class { public function siteUrl() { return '/s/a/page/access-contact'; } } : null;
                }
            };
        }
    };
};
$pageUrl = function (?string $setting) use ($view, $record, &$asked): string {
    $asked = [];
    if ($setting === null) unset($view->themeSettings['access_page_slug']);
    else $view->themeSettings['access_page_slug'] = $setting;
    $helper = new RecordAccess();
    $helper->setView($view);
    return $helper($record)['accessPageUrl'];
};
dre_check($failures, $checks, 'unset, the access page is access-contact', $pageUrl(null) === '/s/a/page/access-contact' && $asked === ['access-contact']);
dre_check($failures, $checks, 'the old default access falls through to access-contact',
    $pageUrl('access') === '/s/a/page/access-contact' && $asked === ['access', 'access-contact'], implode(',', $asked));
dre_check($failures, $checks, 'any other slug is taken as set, without a fallback', $pageUrl('help') === '' && $asked === ['help']);
dre_check($failures, $checks, 'an empty slug switches the link off without a query', $pageUrl('') === '' && $asked === []);
unset($view->themeSettings['access_page_slug']);
unset($view->callbacks['currentSite'], $view->callbacks['api']);

// --- A project links to its records ------------------------------------------
// Its records are the items whose dcterms:isPartOf names it, searched in DRE
// Search with the project facet; the item set holding them is never the link
// (it redirects to the project), only named when it calls the corpus otherwise.
$queries = [];
$recordCount = 487;
$setTitles = ['U-Matic Tapes of the Liberia Broadcasting System', 'Of Art Worlds – Collecting and Archiving'];
$view->callbacks['currentSite'] = fn() => new class {
    public function id() { return 1; }
    public function url() { return '/s/a'; }
};
$view->callbacks['dreSearchBar'] = fn() => '';
$view->callbacks['api'] = function () use (&$queries, &$recordCount, &$setTitles) {
    return new class($queries, $recordCount, $setTitles) {
        public function __construct(private array &$queries, private int &$count, private array &$titles) {}
        public function searchOne(string $resource, array $query) {
            return new class { public function getContent() { return null; } };
        }
        public function search(string $resource, array $query) {
            $this->queries[] = [$resource, $query];
            $content = [];
            if ($resource === 'item_sets' && ($query['property'][0]['type'] ?? '') === 'res') {
                foreach ($this->titles as $i => $title) {
                    $content[] = new class(6263 + $i, $title) {
                        public function __construct(private int $i, private string $t) {}
                        public function id() { return $this->i; }
                        public function displayTitle() { return $this->t; }
                    };
                }
            }
            $total = $resource === 'items' ? $this->count : count($content);
            return new class($content, $total) {
                public function __construct(private array $c, private int $t) {}
                public function getContent() { return $this->c; }
                public function getTotalResults() { return $this->t; }
            };
        }
    };
};
$project->values['dre:id'] = [new ThemeTestValue('UBT_ELTVTapes2021')];
$recordsHelper = new RecordAccess();
$recordsHelper->setView($view);
$access = $recordsHelper($project);
$countQuery = array_values(array_filter($queries, fn ($q) => $q[0] === 'items'))[0][1] ?? [];
dre_check($failures, $checks, 'a project counts the records that link to it through dcterms:isPartOf, not an item set',
    ($countQuery['property'][0]['property'] ?? null) === 'dcterms:isPartOf' && ($countQuery['property'][0]['type'] ?? null) === 'res'
    && ($countQuery['property'][0]['text'] ?? null) === '1790' && ($access['records']['count'] ?? null) === 487);
dre_check($failures, $checks, 'the records link opens DRE Search on the project id',
    ($access['records']['href'] ?? '') === '/s/a/dre-search?profile=research_items&f.project_id_s=1790');
dre_check($failures, $checks, 'only a collection named differently from its project is named',
    ($access['records']['collections'] ?? null) === ['U-Matic Tapes of the Liberia Broadcasting System']);
$panel = $view->render('common/record-access', ['resource' => $project, 'access' => $access]);
dre_check($failures, $checks, 'the project panel links to its records with their number and names the corpus',
    str_contains($panel, 'href="/s/a/dre-search?profile=research_items&amp;f.project_id_s=1790"')
    && str_contains($panel, 'Search its 487 records')
    && str_contains($panel, 'The collection U-Matic Tapes of the Liberia Broadcasting System')
    && !str_contains($panel, 'item-set'));
dre_check($failures, $checks, 'a project page carries no notice under its title',
    $view->render('common/record-notice', ['access' => $access]) === '');
$recordCount = 0;
$access = $recordsHelper($project);
dre_check($failures, $checks, 'a project with no visible record gives no records row', $access['records'] === []
    && !str_contains($view->render('common/record-access', ['resource' => $project, 'access' => $access]), 'Search its'));
unset($project->values['dre:id'], $view->callbacks['currentSite'], $view->callbacks['api'], $view->callbacks['dreSearchBar']);
dre_check($failures, $checks, 'a corpus restating its project is the same name',
    RecordAccess::sameName('Humanities for Humanitarians. An Experiment in the Public Impact', 'Humanities for Humanitarians')
    && RecordAccess::sameName('Mobilities and Socialities: Covid-19 in the Drylands', 'Mobilities and Socialities: COVID-19 in the Drylands of Africa and Beyond')
    && !RecordAccess::sameName('Youth and Informal Labour Migration in West Africa Urban Corridors', 'Mobilities and Flows Across West African Urban Corridors'));

// --- Pure helpers ------------------------------------------------------------
dre_check($failures, $checks, 'an RDSpace handle is named', RecordAccess::linkLabel('https://rdspace.uni-bayreuth.de/handle/1') === 'RDSpace, University of Bayreuth');

// --- Rendering ---------------------------------------------------------------
$access = $helper($record);
$notice = $view->render('common/record-notice', ['access' => $access]);
dre_check($failures, $checks, 'the record notice says plainly what the page is',
    str_contains($notice, 'This page is a catalogue record.') && str_contains($notice, 'copies for reference and may show only part of it')
    && !str_contains($notice, 'holds only this description'));
dre_check($failures, $checks, 'the notice names the project and carries no other link',
    str_contains($notice, '>Of Art Worlds</a>') && substr_count($notice, '<a ') === 1);

$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $access]);
dre_check($failures, $checks, 'the panel names the PI and the holder that is not the contact',
    str_contains($panel, '>Vierke, Ulf</a>') && str_contains($panel, 'Not Iwalewahaus Bayreuth: it keeps the material'));
dre_check($failures, $checks, 'the team is a link to the project page, never a list of names',
    str_contains($panel, 'or the research team of <a href="/s/a/item/1790">Of Art Worlds</a>') && !str_contains($panel, 'Researcher, 1'));
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => ['researchers' => []] + $access]);
dre_check($failures, $checks, 'a team that is only its PIs is not offered again as "the research team"',
    str_contains($panel, '>Vierke, Ulf</a>') && !str_contains($panel, 'research team of'));
dre_check($failures, $checks, 'without a form module the report is a mailto', str_contains($panel, 'class="record-access__report-link" href="mailto:'));
dre_check($failures, $checks, 'the panel titles are escaped', !str_contains($panel . $notice, '<untitled>'));

$view->callbacks['contactUs'] = fn(array $options) => '<button class="contact-us-button" data-id="' . $options['resource']->id() . '">Send a message</button>';
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $access]);
dre_check($failures, $checks, 'with ContactUs active the report is its form, for this record',
    str_contains($panel, 'data-id="8698"') && !str_contains($panel, 'record-access__report-link'));
$view->callbacks['contactUs'] = function () { throw new RuntimeException('mail transport missing'); };
$view->callbacks['IntegrationWarning'] = fn() => null;
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $access]);
dre_check($failures, $checks, 'a failing form module falls back to the mailto', str_contains($panel, 'record-access__report-link'));
unset($view->callbacks['contactUs']);

unset($record->values['dre:collectionUrl'], $record->values['fabio:hasURL'], $record->values['bibo:doi']);
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $helper($record)]);
dre_check($failures, $checks, 'a record with media but no link points to this page',
    str_contains($panel, 'On this page, possibly in part') && !str_contains($panel, 'None linked') && !str_contains($panel, 'may be restricted'));
$record->mediaList = [];
$access = $helper($record);
$panel = $view->render('common/record-access', ['resource' => $record, 'access' => $access]);
dre_check($failures, $checks, 'a record with neither media nor link says so', str_contains($panel, 'None linked to this record.') && !str_contains($panel, 'On this page'));
dre_check($failures, $checks, 'without media the notice says AMIRA holds only the description',
    str_contains($view->render('common/record-notice', ['access' => $access]), 'AMIRA holds only this description and cannot supply the material itself'));
$record->mediaList = [new stdClass()];

$projectAccess = $helper($project);
$statement = $view->render('common/record-access', ['resource' => $project, 'access' => $projectAccess]);
dre_check($failures, $checks, 'the project panel says whose descriptions these are, who to ask and where to write',
    str_contains($statement, 'Access and contact')
    && str_contains($statement, 'answers for the descriptions')
    && str_contains($statement, '>Vierke, Ulf</a>')
    && str_contains($statement, 'the project’s researchers, listed on this page')
    && str_contains($statement, 'mailto:' . RecordAccess::DEFAULT_EMAIL)
    && str_contains(rawurldecode($projectAccess['requestMailto']), 'Access request: project 1790: Of Art Worlds'));
dre_check($failures, $checks, 'nothing renders for a non-research record', $view->render('common/record-notice', ['access' => []]) === '' && $view->render('common/record-access', ['resource' => $publication, 'access' => []]) === '');

// --- Held copy (the ICDL bibliography) ----------------------------------------
class HeldContactResource extends AccessTestResource
{
    public function sites(): array
    {
        return [
            new class { public function isPublic() { return false; } public function slug() { return 'staging'; } },
            new class { public function isPublic() { return true; } public function slug() { return 'amira'; } },
        ];
    }
    public function siteUrl(string $slug): string { return '/s/' . $slug . '/item/' . $this->id(); }
}
$heldStatement = 'A copy of this work is held by the ICDL but is not published here.';
$held = new AccessTestResource('Situated Knowledges', 51695);
$held->values = [
    'dcterms:accessRights' => [new ThemeTestValue($heldStatement)],
    'bibo:uri' => [new ThemeTestValue('https://www.jstor.org/stable/3178066', 'uri')],
];
dre_check($failures, $checks, 'a held copy gets nothing on a site that does not turn the card on', $helper($held) === []);

$contact = new HeldContactResource('Vogt-William, Christine', 415);
$contact->values = ['fabio:hasURL' => [new ThemeTestValue('https://www.example.org/staff/cvw', 'uri')]];
$view->themeSettings['held_copy_card'] = '1';
$view->themeSettings['held_copy_contact_id'] = '415';
$savedApi = $view->callbacks['api'] ?? null;
$savedSite = $view->callbacks['currentSite'] ?? null;
$view->callbacks['currentSite'] = fn() => new class { public function id() { return 3; } public function title() { return 'ICDL'; } };
$view->callbacks['api'] = fn() => new class($contact) {
    public function __construct(private $person) {}
    public function read(string $resource, int $id) {
        if ($id !== 415) throw new RuntimeException('not found');
        return new class($this->person) { public function __construct(private $p) {} public function getContent() { return $this->p; } };
    }
    public function searchOne(string $resource, array $query) { return new class { public function getContent() { return null; } }; }
};
$heldAccess = $helper($held);
dre_check($failures, $checks, 'a held copy is its own kind, with its statement and links',
    ($heldAccess['kind'] ?? '') === 'held' && $heldAccess['statement'] === $heldStatement
    && array_column($heldAccess['links'], 'href') === ['https://www.jstor.org/stable/3178066']);
dre_check($failures, $checks, 'the site names its contact, linked on a public site, with their staff page',
    $heldAccess['contactSource'] === 'mediator'
    && $heldAccess['contacts'] === [['label' => 'Vogt-William, Christine', 'href' => '/s/amira/item/415', 'staffPage' => 'https://www.example.org/staff/cvw']]);
dre_check($failures, $checks, 'the mail subjects carry the site name, not AMIRA',
    str_contains(rawurldecode($heldAccess['requestMailto']), '[ICDL] Access request: record 51695: Situated Knowledges')
    && !str_contains(rawurldecode($heldAccess['requestMailto'] . $heldAccess['reportMailto']), 'AMIRA'));
$heldPanel = $view->render('common/record-access', ['resource' => $held, 'access' => $heldAccess]);
dre_check($failures, $checks, 'the held-copy card shows the copy, the statement, the contact and the DRE fallback',
    str_contains($heldPanel, 'Access to this material') && str_contains($heldPanel, $heldStatement)
    && str_contains($heldPanel, 'www.jstor.org') && str_contains($heldPanel, '>Vogt-William, Christine</a>')
    && str_contains($heldPanel, 'Write to the DRE'));
dre_check($failures, $checks, 'a held copy gets no catalogue-record notice', $view->render('common/record-notice', ['access' => $heldAccess]) === '');

$view->themeSettings['access_contact_label'] = 'the ICDL team';
$labelledPanel = $view->render('common/record-access', ['resource' => $held, 'access' => $helper($held)]);
dre_check($failures, $checks, 'access_contact_label replaces DRE phrasing on the card',
    str_contains($labelledPanel, 'Write to the ICDL team:') && !str_contains($labelledPanel, 'Write to the DRE'));
unset($view->themeSettings['access_contact_label']);

$multiRights = new AccessTestResource('Multi-rights work', 51697);
$multiRights->values = [
    'dcterms:accessRights' => [new ThemeTestValue('Open access'), new ThemeTestValue($heldStatement)],
];
dre_check($failures, $checks, 'heldCopyStatement prefers a descriptive statement over generic labels',
    ($helper($multiRights)['statement'] ?? '') === $heldStatement);

$view->themeSettings['held_copy_contact_id'] = '999';
$fallback = $helper($held);
dre_check($failures, $checks, 'an unreadable contact falls back to the DRE mailbox', $fallback['contactSource'] === 'dre' && $fallback['contacts'] === []);
$bare = new AccessTestResource('No statement', 51696);
dre_check($failures, $checks, 'a record without a statement gets nothing even with the card on', $helper($bare) === []);
dre_check($failures, $checks, 'a research record stays a research record with the card on', ($helper($record)['kind'] ?? '') === 'record');
unset($view->themeSettings['held_copy_card'], $view->themeSettings['held_copy_contact_id']);
if ($savedApi !== null) $view->callbacks['api'] = $savedApi; else unset($view->callbacks['api']);
if ($savedSite !== null) $view->callbacks['currentSite'] = $savedSite; else unset($view->callbacks['currentSite']);

dre_report('RecordAccess', $failures, $checks);
