<?php
namespace OmekaTheme\Helper;
use Laminas\View\Helper\AbstractHelper;

require_once __DIR__ . '/ValueReader.php';
require_once __DIR__ . '/ProjectCollections.php';
require_once __DIR__ . '/SiteChrome.php';

/**
 * Who to ask, and where the material is: access data for a record, no markup.
 *
 * AMIRA is a catalogue. Its research items describe recordings, photographs and
 * artworks that are kept elsewhere — and in October 2026 visitors who missed that
 * wrote to the institutions named under "Current location" asking for copies.
 * Nothing on the page told them otherwise, and the only field that looked like a
 * contact was the holding institution. (Issue #10.)
 *
 * This helper resolves, for the item page:
 *
 *  - a RESEARCH RECORD — an item whose `dcterms:isPartOf` links to a project: the
 *    project(s), who to contact about access, the online copies the record links
 *    to, and whether the holding institution should be named as *not* the contact;
 *  - a PROJECT — an item of class `foaf:Project`: the facts its standard statement
 *    is built from (its records and contacts).
 *
 *  - a HELD COPY — on a site that turns it on (`held_copy_card`), a record with
 *    no project that carries `dcterms:accessRights`: a catalogue whose records
 *    describe works it holds a copy of but does not publish (the ICDL
 *    bibliography: the publisher PDFs of its old site). Its online copies, that
 *    statement, and the contact the site names (`held_copy_contact_id`).
 *
 * Anything else — publications, podcasts, videos, people, subjects — gets []: they
 * are not research data, and a notice there would say something untrue. The
 * held-copy card is off by default, so AMIRA's publications, whose
 * `dcterms:accessRights` says "Open access" or "Closed access", never get it.
 *
 * Both are detected by resource CLASS, never by template id: the theme pins no
 * Omeka ids, and every research item already links to its project.
 *
 * Contact resolution, per project:
 *
 *      dcterms:mediator  →  the project team (dcterms:creator PIs,
 *                           foaf:member researchers)  →  the DRE mailbox
 *
 * `dcterms:mediator` ("an entity that mediates access to the resource") is the
 * hand-set override for a project whose PI has left, or an external collection
 * whose holder IS the contact. MongoDB2OmekaS does not manage it on projects, so a
 * value set in Omeka survives every sync.
 *
 * A PI or mediator whose Person item carries a `fabio:hasURL` (the institutional
 * staff page, synced from MongoDB) brings it along as `staffPage`, so a visitor
 * can reach a current address without first opening the Person record.
 *
 * @phpstan-type Link array{label: string, href: string}
 * @phpstan-type Person array{label: string, href: string, staffPage?: string}
 * @phpstan-type Contact array{source: 'mediator'|'team'|'dre', contacts: list<Person>, pis: list<Person>, researchers: list<Person>}
 * @phpstan-type ProjectRecords array{href: string, count: int, collections: list<string>}|array{}
 * @phpstan-type ProjectAccess array{email: string, accessPageUrl: string, siteTitle: string, contactLabel: string, kind: 'project', id: int, title: string, permalink: string, records: ProjectRecords, contactSource: 'mediator'|'team'|'dre', contacts: list<Person>, pis: list<Person>, researchers: list<Person>, reportMailto: string, requestMailto: string}
 * @phpstan-type HeldCopyAccess array{email: string, accessPageUrl: string, siteTitle: string, contactLabel: string, kind: 'held', id: int, title: string, permalink: string, statement: string, projects: list<Link>, contactSource: 'mediator'|'dre', contacts: list<Person>, pis: list<Person>, researchers: list<Person>, holders: list<string>, links: list<Link>, hasMedia: bool, reportMailto: string, requestMailto: string}
 * @phpstan-type RecordAccessData array{email: string, accessPageUrl: string, siteTitle: string, contactLabel: string, kind: 'record', id: int, title: string, permalink: string, projects: list<Link>, contactSource: 'mediator'|'team'|'dre', contacts: list<Person>, pis: list<Person>, researchers: list<Person>, holders: list<string>, links: list<Link>, hasMedia: bool, reportMailto: string, requestMailto: string}
 */
final class RecordAccess extends AbstractHelper
{
    public const DEFAULT_EMAIL = 'africamultiple-digital@uni-bayreuth.de';
    /**
     * The "Access & contact" page of the menu's Access & reuse section
     * (view/common/nav-menu.phtml). The default used to be `access`, a slug no
     * AMIRA page has, so "More about access" never rendered; a site whose saved
     * settings still hold the old default falls through to this one.
     */
    public const DEFAULT_PAGE_SLUG = 'access-contact';
    private const LEGACY_PAGE_SLUG = 'access';

    /**
     * Where an online copy can be, in the order a reader should try them, with the
     * name of the system as a visitor would recognise it. A host match wins over the
     * property, so a DSpace permalink filed under `fabio:hasURL` is still named.
     */
    private const LINK_TERMS = ['dre:collectionUrl', 'dre:rdspaceHandle', 'bibo:doi', ValueReader::HAS_URL, 'bibo:uri'];
    /** The statement a held-copy record carries (see the class comment). */
    private const HELD_COPY_TERM = 'dcterms:accessRights';
    /** Generic access labels skipped when a more specific held-copy statement is also present. */
    private const GENERIC_ACCESS_LABELS = [
        'open access', 'public', 'closed access', 'restricted', 'group', 'individual', 'no raw data',
    ];
    private const HOST_LABELS = [
        // The site's own name ("Collections@UBT"), not "UB Digital Collections".
        'collections.uni-bayreuth.de' => 'Collections@UBT, University of Bayreuth', // @translate
        'rdspace.uni-bayreuth.de' => 'RDSpace, University of Bayreuth', // @translate
        'doi.org' => 'Publisher’s page (DOI)', // @translate
    ];

    /**
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return ProjectAccess|RecordAccessData|HeldCopyAccess|array{}
     */
    public function __invoke($resource): array
    {
        $view = $this->getView();
        if (!($view->themeSetting('access_notices') ?? true)) {
            return [];
        }

        $isProject = ProjectCollections::isProject($resource);
        $projects = $isProject ? [] : ProjectCollections::projectsOf($resource);
        $statement = '';
        if (!$isProject && !$projects) {
            $statement = $this->heldCopyStatement($resource);
            if ($statement === '') {
                return [];
            }
        }

        $email = trim((string) ($view->themeSetting('access_contact_email') ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = self::DEFAULT_EMAIL;
        }

        $common = [
            'email' => $email,
            'accessPageUrl' => $this->accessPageUrl(),
            'siteTitle' => $this->catalogueName(),
            'contactLabel' => trim((string) ($view->themeSetting('access_contact_label') ?? '')),
        ];

        if ($statement !== '') {
            return $this->heldCopy($resource, $statement, $common);
        }

        if ($isProject) {
            $contact = $this->contactFor([$resource]);
            $project = $common + [
                'kind' => 'project',
                'id' => (int) $resource->id(),
                'title' => (string) $resource->displayTitle(),
                'permalink' => $this->permalink($resource),
                'records' => $this->projectRecords($resource),
                'contactSource' => $contact['source'],
                'contacts' => $contact['contacts'],
                'pis' => $contact['pis'],
                'researchers' => $contact['researchers'],
            ];
            $translate = $this->getView()->plugin('translate');
            $format = $this->getView()->plugin('TranslateFormat');
            $siteName = $common['siteTitle'];
            $project['reportMailto'] = $this->mailto(
                $project,
                $siteName === 'AMIRA'
                    ? $format->translate('[AMIRA] Correction to project %1$s: %2$s', $project['id'], $project['title'])
                    : $format->translate('[%1$s] Correction to project %2$s: %3$s', $siteName, $project['id'], $project['title']),
                $translate('What should be corrected or improved?')
            );
            $project['requestMailto'] = $this->mailto(
                $project,
                $siteName === 'AMIRA'
                    ? $format->translate('[AMIRA] Access request: project %1$s: %2$s', $project['id'], $project['title'])
                    : $format->translate('[%1$s] Access request: project %2$s: %3$s', $siteName, $project['id'], $project['title']),
                $translate('What would you like to access, and for what purpose?')
            );
            return $project;
        }

        $contact = $this->contactFor($projects);

        // Name the holding institution as NOT the contact only when the project
        // team is: with no team and no override the theme does not know who
        // answers, and for an external collection the holder may well be the
        // right address.
        $holders = $contact['source'] === 'team' ? $this->holders($resource) : [];

        $record = $common + [
            'kind' => 'record',
            'id' => (int) $resource->id(),
            'title' => (string) $resource->displayTitle(),
            'permalink' => $this->permalink($resource),
            'projects' => array_map(fn ($p) => ['label' => (string) $p->displayTitle(), 'href' => (string) $p->url()], $projects),
            'contactSource' => $contact['source'],
            'contacts' => $contact['contacts'],
            'pis' => $contact['pis'],
            'researchers' => $contact['researchers'],
            'holders' => $holders,
            'links' => $this->links($resource),
            'hasMedia' => $this->hasMedia($resource),
        ];
        $translate = $this->getView()->plugin('translate');
        $format = $this->getView()->plugin('TranslateFormat');
        $siteName = $common['siteTitle'];
        $record['reportMailto'] = $this->mailto(
            $record,
            $siteName === 'AMIRA'
                ? $format->translate('[AMIRA] Correction to record %1$s: %2$s', $record['id'], $record['title'])
                : $format->translate('[%1$s] Correction to record %2$s: %3$s', $siteName, $record['id'], $record['title']),
            $translate('What should be corrected or improved?')
        );
        $record['requestMailto'] = $this->mailto(
            $record,
            $siteName === 'AMIRA'
                ? $format->translate('[AMIRA] Access request: record %1$s: %2$s', $record['id'], $record['title'])
                : $format->translate('[%1$s] Access request: record %2$s: %3$s', $siteName, $record['id'], $record['title']),
            $translate('What would you like to access, and for what purpose?')
        );

        return $record;
    }

    /**
     * The held-copy statement of a record without a project, '' when the site
     * does not show held-copy cards or the record carries none. When multiple
     * `dcterms:accessRights` literals are present, prefers a descriptive
     * statement over generic access labels ("Open access", "Public", …).
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     */
    private function heldCopyStatement($resource): string
    {
        $on = $this->getView()->themeSetting('held_copy_card');
        if (!$on) {
            return '';
        }
        $first = '';
        foreach (ValueReader::values($resource, self::HELD_COPY_TERM) as $value) {
            $text = trim((string) $value);
            if ($text === '') {
                continue;
            }
            if ($first === '') {
                $first = $text;
            }
            if (!in_array(mb_strtolower($text), self::GENERIC_ACCESS_LABELS, true)) {
                return $text;
            }
        }
        return $first;
    }

    /**
     * The held-copy card: online copies, the record's statement, and the
     * contact the site names, else the DRE mailbox. The mail subjects carry the
     * site's name, not AMIRA's: the record is not AMIRA's.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param array{email: string, accessPageUrl: string, siteTitle: string, contactLabel: string} $common
     * @return HeldCopyAccess
     */
    private function heldCopy($resource, string $statement, array $common): array
    {
        $contact = $this->siteContact();
        $record = $common + [
            'kind' => 'held',
            'id' => (int) $resource->id(),
            'title' => (string) $resource->displayTitle(),
            'permalink' => $this->permalink($resource),
            'statement' => $statement,
            'projects' => [],
            'contactSource' => $contact ? 'mediator' : 'dre',
            'contacts' => $contact ? [$contact] : [],
            'pis' => [],
            'researchers' => [],
            'holders' => [],
            'links' => $this->links($resource),
            'hasMedia' => $this->hasMedia($resource),
        ];
        $format = $this->getView()->plugin('TranslateFormat');
        $translate = $this->getView()->plugin('translate');
        $site = $this->siteTitle();
        $record['reportMailto'] = $this->mailto(
            $record,
            $format->translate('[%1$s] Correction to record %2$s: %3$s', $site, $record['id'], $record['title']),
            $translate('What should be corrected or improved?')
        );
        $record['requestMailto'] = $this->mailto(
            $record,
            $format->translate('[%1$s] Access request: record %2$s: %3$s', $site, $record['id'], $record['title']),
            $translate('What would you like to access, and for what purpose?')
        );
        return $record;
    }

    /**
     * The person the site names for held-copy requests (`held_copy_contact_id`,
     * an item id), linked to their record on a public site that holds it, with
     * their staff page. null when unset or unreadable: the DRE answers then.
     *
     * @return Person|null
     */
    private function siteContact(): ?array
    {
        $view = $this->getView();
        $id = (int) trim((string) ($view->themeSetting('held_copy_contact_id') ?? ''));
        if ($id <= 0) {
            return null;
        }
        try {
            $person = $view->api()->read('items', $id)->getContent();
        } catch (\Throwable $e) {
            return null;
        }
        $href = '';
        $currentSlug = '';
        try {
            $current = $view->currentSite();
            if ($current && method_exists($current, 'slug')) {
                $currentSlug = (string) $current->slug();
            }
        } catch (\Throwable $e) {
            $currentSlug = '';
        }
        try {
            $firstPublic = '';
            foreach ($person->sites() as $site) {
                if (!$site->isPublic()) {
                    continue;
                }
                $slug = (string) $site->slug();
                if ($currentSlug !== '' && $slug === $currentSlug) {
                    $href = (string) $person->siteUrl($slug);
                    break;
                }
                if ($firstPublic === '') {
                    $firstPublic = (string) $person->siteUrl($slug);
                }
            }
            if ($href === '') {
                $href = $firstPublic;
            }
        } catch (\Throwable $e) {
            $href = '';
        }
        $contact = ['label' => (string) $person->displayTitle(), 'href' => $href];
        $staffPage = $this->staffPage($person);
        if ($staffPage !== '') {
            $contact['staffPage'] = $staffPage;
        }
        return $contact;
    }

    private function siteTitle(): string
    {
        try {
            $site = $this->getView()->currentSite();
            $title = $site ? trim((string) $site->title()) : '';
            return $title !== '' ? $title : 'DRE';
        } catch (\Throwable $e) {
            return 'DRE';
        }
    }

    /**
     * Catalogue name used in access prose and mail subjects: keeps the concise
     * "AMIRA" on AMIRA, in any language (or when no site is present) and uses the site's own
     * title on every other site.
     */
    private function catalogueName(): string
    {
        try {
            $site = $this->getView()->currentSite();
            if (!$site) {
                return 'AMIRA';
            }
            if (method_exists($site, 'slug') && SiteChrome::describes($site, $this->getView())) {
                return 'AMIRA';
            }
            $title = trim((string) $site->title());
            return $title !== '' ? $title : 'AMIRA';
        } catch (\Throwable $e) {
            return 'AMIRA';
        }
    }

    /**
     * A mailto to the DRE mailbox that carries the record's id, title and
     * permalink, so the DRE never has to ask which record was meant: one for an
     * error report (when no form module is active), one for an access request.
     *
     * @param array{id: int, title: string, email: string, permalink?: string} $access
     */
    private function mailto(array $access, string $subject, string $prompt): string
    {
        $format = $this->getView()->plugin('TranslateFormat');
        $body = $format->translate('Record: %s', $access['permalink'] ?? '') . "\n\n" . $prompt . "\n\n";

        return 'mailto:' . $access['email']
            . '?subject=' . rawurlencode($subject)
            . '&body=' . rawurlencode($body);
    }

    /**
     * The resource's canonical page, '' when it cannot be built.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     */
    private function permalink($resource): string
    {
        try {
            return (string) $resource->url(null, true);
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Who answers access requests for these projects.
     *
     *  - 'mediator': the hand-set `dcterms:mediator` override, in `contacts`;
     *  - 'team': the project team — its PIs (`dcterms:creator`) in `pis` and its
     *    other researchers (`foaf:member`, PIs removed) in `researchers`;
     *
     * Contacts and PIs carry their staff page, when they have one; the
     * researchers, who are not listed on records, do not.
     *  - 'dre': nobody is known, so the DRE mailbox answers.
     *
     * @param list<\Omeka\Api\Representation\AbstractResourceEntityRepresentation> $projects
     * @return Contact
     */
    private function contactFor(array $projects): array
    {
        $collect = function (string $term, bool $staffPages = false) use ($projects): array {
            $out = [];
            foreach ($projects as $project) {
                foreach ($this->linkedTitles($project, $term, $staffPages) as $person) {
                    $out[$person['label']] = $person;
                }
            }
            return $out;
        };

        $mediators = $collect('dcterms:mediator', true);
        if ($mediators) {
            return ['source' => 'mediator', 'contacts' => array_values($mediators), 'pis' => [], 'researchers' => []];
        }

        $pis = $collect('dcterms:creator', true);
        $researchers = array_diff_key($collect('foaf:member'), $pis);
        if ($pis || $researchers) {
            return ['source' => 'team', 'contacts' => [], 'pis' => array_values($pis), 'researchers' => array_values($researchers)];
        }

        return ['source' => 'dre', 'contacts' => [], 'pis' => [], 'researchers' => []];
    }

    /**
     * The institutions a record says keep the material, by name. A current
     * location can also be the country or town the material is in, which keeps
     * nothing and answers nobody.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return list<string>
     */
    private function holders($resource): array
    {
        $names = [];
        foreach (['dcterms:provenance', 'marcrel:rps'] as $term) {
            foreach (ValueReader::values($resource, $term) as $value) {
                $entry = ValueReader::entry($value, true);
                $class = $entry && $entry['resource'] ? $entry['resource']->resourceClass() : null;
                if ($entry && !($class && $class->term() === 'dcterms:Location')) {
                    $names[] = $entry['label'];
                }
            }
        }
        return array_values(array_unique($names));
    }

    /**
     * Labels (and record links) of a property's values, as
     * ValueReader::entries() reads them. With $staffPages, a linked item's
     * staff page rides along as `staffPage`.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return list<Person>
     */
    private function linkedTitles($resource, string $term, bool $staffPages = false): array
    {
        $extra = null;
        if ($staffPages) {
            $extra = function (array $entry): array {
                $staffPage = $entry['resource'] ? $this->staffPage($entry['resource']) : '';
                return $staffPage !== '' ? ['staffPage' => $staffPage] : [];
            };
        }
        /** @var list<Person> $people */
        $people = ValueReader::entries($resource, $term, false, $extra);
        return $people;
    }

    /**
     * People or projects as a "; "-separated run of links, the way the access
     * panel and the record notice print them. A person with a staff page gets
     * it after the name, "Vierke, Ulf (staff page)"; that link text repeats per
     * person, so its accessible name says whose page it is.
     *
     * @param list<array{label: string, href: string, staffPage?: string}> $links
     */
    public function linkList(array $links): string
    {
        $view = $this->getView();
        $escHtml = $view->plugin('escapeHtml');
        $escAttr = $view->plugin('escapeHtmlAttr');
        $translate = $view->plugin('translate');
        $format = $view->plugin('TranslateFormat');
        $parts = [];
        foreach ($links as $link) {
            $part = $link['href'] !== ''
                ? '<a href="' . $escAttr($link['href']) . '">' . $escHtml($link['label']) . '</a>'
                : $escHtml($link['label']);
            if (!empty($link['staffPage'])) {
                $part .= ' (<a href="' . $escAttr($link['staffPage']) . '" aria-label="'
                    . $escAttr($format->translate('Staff page of %s', $link['label'])) . '">'
                    . $escHtml($translate('staff page')) . '</a>)';
            }
            $parts[] = $part;
        }
        return implode('; ', $parts);
    }

    /**
     * A person's staff page: the first web address under `fabio:hasURL`, which
     * MongoDB2OmekaS writes from `dev.persons.url`. '' when there is none.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $person
     */
    private function staffPage($person): string
    {
        foreach (ValueReader::values($person, ValueReader::HAS_URL) as $value) {
            $href = ValueReader::url($value);
            if ($href !== '') {
                return $href;
            }
        }
        return '';
    }

    /**
     * Online copies, named by the system they lead to. Duplicate URLs collapse.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return list<Link>
     */
    private function links($resource): array
    {
        $translate = $this->getView()->plugin('translate');
        $out = [];
        foreach (self::LINK_TERMS as $term) {
            foreach (ValueReader::values($resource, $term) as $value) {
                $href = ValueReader::url($value, $term === 'bibo:doi');
                // Scheme, host case, dx./www., a trailing slash and a DOI's case
                // do not make a second copy; another path's case does.
                $key = ValueReader::comparableUrl($href);
                if ($href === '' || isset($out[$key])) {
                    continue;
                }
                $out[$key] = ['label' => $translate(self::linkLabel($href)), 'href' => $href];
            }
        }
        return array_values($out);
    }

    /** The visitor-facing name for a link: a known system, else its host. */
    public static function linkLabel(string $href): string
    {
        $known = ValueReader::matchHost($href, self::HOST_LABELS);
        if ($known !== null) {
            return self::HOST_LABELS[$known];
        }
        $host = ValueReader::host($href);
        return $host !== '' ? $host : $href;
    }

    /**
     * Whether a collection's title only restates its project's: most item sets
     * carry the project title, sometimes longer or recased ("Humanities for
     * Humanitarians. An Experiment …"). Compared on the opening 25 letters and
     * digits, so only a corpus with a name of its own ("U-Matic Tapes of the
     * Liberia Broadcasting System") is worth naming.
     */
    public static function sameName(string $a, string $b): bool
    {
        $norm = fn (string $s): string => trim((string) preg_replace('~[^\p{L}\p{N}]+~u', ' ', mb_strtolower($s)));
        $a = $norm($a);
        $b = $norm($b);
        $k = min(25, mb_strlen($a), mb_strlen($b));
        return $k === 0 || mb_substr($a, 0, $k) === mb_substr($b, 0, $k);
    }

    /**
     * The project's own records: the items that link to it through
     * `dcterms:isPartOf`, explored in DRE Search with the project facet applied
     * (ProjectCollections). The item set the sync files them in holds the same
     * records and now redirects here, so it is never the link; its title is
     * kept as `collections` when it names the corpus differently from the
     * project (the U-Matic tapes of project 1797). [] when no visible record
     * links to the project: the statement then simply carries no link.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return ProjectRecords
     */
    private function projectRecords($resource): array
    {
        $projects = $this->getView()->plugin('ProjectCollections');
        $count = $projects->recordCount($resource);
        $href = $count > 0 ? $projects->recordsUrl($resource) : '';
        if ($href === '') {
            return [];
        }
        $title = (string) $resource->displayTitle();
        $collections = [];
        foreach ($projects->collectionsOf($resource) as $set) {
            $name = trim((string) $set->displayTitle());
            if ($name !== '' && !self::sameName($name, $title)) {
                $collections[] = $name;
            }
        }
        return ['href' => $href, 'count' => $count, 'collections' => array_values(array_unique($collections))];
    }

    /** @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource */
    private function hasMedia($resource): bool
    {
        try {
            return method_exists($resource, 'media') && (bool) $resource->media();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** The access page URL, once looked up: one API query per request, not per call. */
    private ?string $accessPageUrl = null;

    /** The site's "Access & contact" page, when one is published under the slug. */
    private function accessPageUrl(): string
    {
        return $this->accessPageUrl ??= $this->findAccessPageUrl();
    }

    private function findAccessPageUrl(): string
    {
        $view = $this->getView();
        $slug = trim((string) ($view->themeSetting('access_page_slug') ?? self::DEFAULT_PAGE_SLUG));
        if ($slug === '') {
            return '';
        }
        $slugs = $slug === self::LEGACY_PAGE_SLUG ? [$slug, self::DEFAULT_PAGE_SLUG] : [$slug];
        try {
            $site = $view->currentSite();
            if (!$site) {
                return '';
            }
            foreach ($slugs as $candidate) {
                $page = $view->api()->searchOne('site_pages', ['site_id' => $site->id(), 'slug' => $candidate])->getContent();
                if ($page) {
                    return (string) $page->siteUrl();
                }
            }
            return '';
        } catch (\Throwable $e) {
            return '';
        }
    }
}
