<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

require_once __DIR__ . '/ValueReader.php';
require_once __DIR__ . '/SiteChrome.php';

/**
 * A research project and the item sets that hold its records.
 *
 * Every project in AMIRA exists twice: as an item of class `foaf:Project` (its
 * description, team, statement and visualisations) and as the item set
 * MongoDB2OmekaS files its collection's records in. The two hold the same
 * records — every one of them also links to the project through
 * `dcterms:isPartOf` — so the project item is the page a visitor should land
 * on, and the item set is only the collection's container (DRE SEO redirects
 * its page to the project).
 *
 * The link between the two, as MongoDB2OmekaS writes it:
 *
 *  - the item set's own `dcterms:isPartOf` names the project item;
 *  - before that, and as a fallback, both carry the collection code as `dre:id`
 *    (e.g. UFB_AfroDigital).
 *
 * Projects are recognised by class, never by template or item-set id: the theme
 * pins no Omeka ids. isProject() and projectsOf() are the theme's one rule for
 * that (RecordAccess asks them too). Everything degrades to "no project" / [] / 0.
 */
final class ProjectCollections extends AbstractHelper
{
    private const PROJECT_CLASS = 'foaf:Project';
    /**
     * A project is an item (on AMIRA no item set or media carries the class),
     * so links typed to those never name one.
     */
    private const NON_ITEM_LINK_TYPES = ['resource:itemset', 'resource:media'];
    /**
     * What the Linked resources block renders on a project's page while DRE
     * Search may list the project's records instead: item/show.phtml either
     * drops it (the records block rendered) or renders the block for real.
     */
    public const DEFERRED_LINKED_RESOURCES = '<!-- dre-theme: linked resources wait for the project records -->';

    public function __invoke(): self
    {
        return $this;
    }

    /**
     * Whether a resource is a research project item.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation|null $resource
     */
    public static function isProject($resource): bool
    {
        try {
            $class = $resource ? $resource->resourceClass() : null;
            return $class && $class->term() === self::PROJECT_CLASS;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * The (visible) projects a resource belongs to: its `dcterms:isPartOf`
     * links to foaf:Project items, once each, in value order.
     *
     * Not an allowlist of data types: the sync writes `resource:item`, but the
     * Research Items template declares the property as a custom vocabulary
     * (`customvocab:N`), which is what a value saved in the admin form
     * carries. Any value linking an item of the project class counts.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @return list<\Omeka\Api\Representation\AbstractResourceEntityRepresentation>
     */
    public static function projectsOf($resource): array
    {
        $projects = [];
        foreach (ValueReader::values($resource, ValueReader::IS_PART_OF) as $value) {
            try {
                if (in_array(strtolower((string) $value->type()), self::NON_ITEM_LINK_TYPES, true)) {
                    continue;
                }
                $linked = $value->valueResource();
                if ($linked && $linked->resourceName() === 'items' && self::isProject($linked)) {
                    $projects[(int) $linked->id()] = $linked;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }
        return array_values($projects);
    }

    /**
     * The (visible) project whose records an item set holds, or null.
     *
     * @param \Omeka\Api\Representation\ItemSetRepresentation $itemSet
     * @return \Omeka\Api\Representation\AbstractResourceEntityRepresentation|null
     */
    public function projectOf($itemSet)
    {
        try {
            $projects = self::projectsOf($itemSet);
            if ($projects) {
                return $projects[0];
            }
            $code = ValueReader::firstLiteral($itemSet, ValueReader::DRE_ID);
            if ($code === '') {
                return null;
            }
            $api = $this->getView()->api();
            $query = ['property' => [self::eq(ValueReader::DRE_ID, $code)], 'limit' => 5] + $this->siteFilter();
            // Projects only: other records can carry the same identifier, and
            // under the limit they could push the project out of the results.
            $class = $api->search('resource_classes', ['term' => self::PROJECT_CLASS, 'limit' => 1])->getContent()[0] ?? null;
            if ($class) {
                $query['resource_class_id'] = (int) $class->id();
            }
            $items = $api->search('items', $query)->getContent();
            foreach ($items ?: [] as $item) {
                if (self::isProject($item)) {
                    return $item;
                }
            }
        } catch (\Throwable $e) {
            // A failed lookup is "no project", not a broken page.
        }
        return null;
    }

    /**
     * The (visible) item sets holding a project's records: those whose
     * `dcterms:isPartOf` names it, then any sharing its `dre:id`.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $project
     * @return list<\Omeka\Api\Representation\ItemSetRepresentation>
     */
    public function collectionsOf($project): array
    {
        $sets = [];
        try {
            $api = $this->getView()->api();
            $siteFilter = $this->siteFilter();
            foreach ($api->search('item_sets', ['property' => [self::res(ValueReader::IS_PART_OF, (int) $project->id())]] + $siteFilter)->getContent() ?: [] as $set) {
                $sets[(int) $set->id()] = $set;
            }
            $code = ValueReader::firstLiteral($project, ValueReader::DRE_ID);
            if ($code !== '') {
                foreach ($api->search('item_sets', ['property' => [self::eq(ValueReader::DRE_ID, $code)]] + $siteFilter)->getContent() ?: [] as $set) {
                    $sets[(int) $set->id()] ??= $set;
                }
            }
        } catch (\Throwable $e) {
            return [];
        }
        return array_values($sets);
    }

    /**
     * How many visible records link to the project through `dcterms:isPartOf`.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $project
     */
    public function recordCount($project): int
    {
        try {
            return (int) $this->getView()->api()->search('items', [
                'property' => [self::res(ValueReader::IS_PART_OF, (int) $project->id())],
                // Only the total is read: no record needs hydrating.
                'limit' => 0,
            ] + $this->siteFilter())->getTotalResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Where a project's records are explored: DRE Search's research items
     * filtered on the project's item id (`project_id_s`, DRE Search 1.35+),
     * which survives a title change and tells same-titled projects apart while
     * the chip still shows the title; else core's item browse filtered on
     * `dcterms:isPartOf`.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $project
     */
    public function recordsUrl($project): string
    {
        $view = $this->getView();
        try {
            if ($this->usesResearchItemsProfile()) {
                $search = $view->plugin('DreSearchUrl');
                $url = $search->filtered('research_items', ['project_id_s' => (string) $project->id()]);
                if ($url !== '') {
                    return $url;
                }
            }
            return (string) $view->url('site/resource', ['controller' => 'item', 'action' => 'browse'], [
                'query' => ['property' => [self::res(ValueReader::IS_PART_OF, (int) $project->id())]],
            ], true);
        } catch (\Throwable $e) {
            return '';
        }
    }

    /** @return array{site_id?: int} */
    private function siteFilter(): array
    {
        try {
            $site = $this->getView()->currentSite();
            if ($site && method_exists($site, 'id')) {
                $id = (int) $site->id();
                if ($id > 0) {
                    return ['site_id' => $id];
                }
            }
        } catch (\Throwable $e) {
            // Unscoped when no current site is available.
        }
        return [];
    }

    /**
     * Whether the current site carries AMIRA's `research_items` DRE Search
     * profile. Non-AMIRA sub-sites fall back to core item browse filtered by
     * `dcterms:isPartOf` instead of linking to a profile they may not have.
     */
    private function usesResearchItemsProfile(): bool
    {
        try {
            $site = $this->getView()->currentSite();
            if (!$site || !method_exists($site, 'slug')) {
                return true;
            }
            return (string) $site->slug() === SiteChrome::PAGES_SITE_SLUG;
        } catch (\Throwable $e) {
            return true;
        }
    }

    /** @return array{joiner: string, property: string, type: string, text: string} */
    private static function eq(string $term, string $text): array
    {
        return ['joiner' => 'and', 'property' => $term, 'type' => 'eq', 'text' => $text];
    }

    /** @return array{joiner: string, property: string, type: string, text: string} */
    private static function res(string $term, int $id): array
    {
        return ['joiner' => 'and', 'property' => $term, 'type' => 'res', 'text' => (string) $id];
    }
}
