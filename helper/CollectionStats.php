<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

require_once __DIR__ . '/SiteChrome.php';

/**
 * Collection-overview statistics for the home hero's stat band.
 *
 * This logic used to sit inline in view/common/banner.phtml — roughly 140 lines
 * of caching, cross-module filesystem reads and API fall-back inside a view
 * template. It is data access, not presentation, so it lives here; the template
 * now just renders whatever array this returns.
 *
 * Resolution order:
 *   1. Cache — Omeka's DB-backed settings, not a per-container temp file. The
 *      org runs several containerised Omeka instances, so a filesystem cache in
 *      sys_get_temp_dir() meant each node recomputed and they could disagree,
 *      and an ephemeral tmpfs dropped it on every deploy. The key carries a
 *      schema version so a change to the metric set ignores a stale shape.
 *   2. DRESearch public source counts for this site, when its service is available.
 *   3. The theme's own API-computed counts, so a standalone DRE theme with no
 *      DRESearch still grounds the hero.
 *
 * DRE Visualizations is deliberately not a source. Its Collection Overview
 * figures are DRESearch's CorpusCounts copied into a snapshot, which the module
 * keeps in private storage (2.29+) and withdraws on every Omeka write. Reading
 * it would couple the theme to the module's internals for a staler copy of
 * step 2. Theme ≤2.35 read the pre-2.29 public asset/data tree, which no
 * longer exists, so that branch had silently stopped matching.
 *
 * Every stage is wrapped in catch(\Throwable): this renders on the home page of
 * every site, and no stat band is always better than a 500. A failure returns
 * an empty array and the hero renders without the band.
 *
 * Returns a list of ['k' => key, 'l' => label, 'n' => value, 's' => subtitle].
 */
final class CollectionStats extends AbstractHelper
{
    /** Cache lifetime in seconds. */
    private const TTL = 3600;

    /**
     * Bump when the shape or metric set changes, to invalidate old caches.
     * v5: dropped Resource types, added Languages / Podcasts / YouTube videos.
     * v6: cache source labels; translate them for each visitor after retrieval.
     * v7: prefer the shared DRESearch corpus definitions, with explicit public scope.
     * v8: stale-on-error values and retry markers.
     * v9: snapshots must match the requested site scope exactly.
     * v10: API-fallback Publications counts the Publications item set, not template labels.
     * v11: added Cluster Chronicles (item set 50105, the writers-in-residence works).
     *
     * The key is `dre_stats_v{N}_{site}`, as it always was, so a live v11
     * cache stays valid; pruneLegacyKeys() derives the versions to delete.
     */
    private const CACHE_VERSION = 11;
    /** The oldest stats key still worth deleting. */
    private const FIRST_PRUNED_VERSION = 3;
    /** The API fallback's item-set map, `dre_stats_set_ids_v{N}`: bump with its title list. */
    private const SET_IDS_VERSION = 3;

    /**
     * The metrics, in DRESearch's CorpusCounts::METRICS order, so the masthead
     * does not silently reshuffle when an install gains or loses DRESearch:
     * the label shown for each key, and where the API fallback counts it, by
     * resource template label or by public item-set title.
     *
     * Resource Types was dropped after 2.24: every other row answers "how much
     * of X does the collection hold" and links to an authority page, but Type
     * of Resource describes the other records rather than being a corpus of its
     * own, and it is the one key the masthead has no route for.
     *
     * Publications is the Publications item set, as in DRESearch, never a sum
     * of template labels. The publication templates grow with every new
     * upstream type, and the set is also curated: records detached from it
     * keep their publication template, so a label sum both missed new types
     * and counted removed records.
     */
    private const METRICS = [
        'researchItems' => [
            'template' => 'Research Items',
            'label' => 'Research items', // @translate
        ],
        'projects' => [
            'template' => 'Projects',
            'label' => 'Projects', // @translate
        ],
        'people' => [
            'template' => 'Persons',
            'label' => 'People', // @translate
        ],
        'organisations' => [
            'template' => 'Organisation',
            'label' => 'Organisations', // @translate
        ],
        'locations' => [
            'template' => 'Location',
            'label' => 'Locations', // @translate
        ],
        'languages' => [
            'set' => 'Languages',
            'label' => 'Languages', // @translate
        ],
        'subjectsTags' => [
            'set' => 'Subjects',
            'label' => 'Subjects & tags', // @translate
        ],
        'publications' => [
            'set' => 'Publications',
            'label' => 'Publications', // @translate
        ],
        'podcasts' => [
            'set' => 'Podcasts',
            'label' => 'Podcasts', // @translate
        ],
        'youtube' => [
            'set' => 'YouTube videos',
            'label' => 'YouTube videos', // @translate
        ],
        // The Cluster's writers in residence (2021–): essays, poems,
        // photographs and events, one record per work, in item set 50105.
        'clusterChronicles' => [
            'set' => 'Cluster Chronicles',
            'label' => 'Cluster Chronicles', // @translate
        ],
    ];

    /** @return array<array<string, mixed>> */
    public function __invoke(?int $siteId = null): array
    {
        $cacheKey = self::statsKey(self::CACHE_VERSION, $siteId);

        $cached = $this->readCache($cacheKey);
        if (null !== $cached) {
            return $this->localize($cached);
        }

        // Retain last good counts during transient upstream failures, and avoid
        // retrying expensive fallbacks on every request during an outage.
        $stale = $this->readCache($cacheKey, 86400);
        if ($this->readCache($cacheKey . '_retry', 60) !== null) {
            return $this->localize($stale ?? []);
        }
        if (null === $stale) {
            // First computation under this key (a new site, or a CACHE_VERSION
            // bump): the keys of earlier versions are dead weight in the
            // settings table, and nothing else ever deletes them.
            $this->pruneLegacyKeys($siteId);
        } else {
            // The hourly expiry is a stampede: every request that lands while
            // one recomputes would recompute too, and each would rewrite the
            // row. The retry marker, taken first, sends the others to the stale
            // counts for the minute it lasts. Settings have no atomic
            // compare-and-set, so a few may still slip through together; the
            // marker narrows the window, it does not close it. Without stale
            // counts every request still computes, so a cold start shows a band.
            $this->writeCache($cacheKey . '_retry', []);
        }
        $stats = $this->fromSearchProfiles($siteId);
        if (null === $stats) {
            $stats = $this->fromApi($siteId);
        }
        if (null === $stats) {
            $this->writeCache($cacheKey . '_retry', []);
            return $this->localize($stale ?? []);
        }

        $this->writeCache($cacheKey, $stats);

        return $this->localize($stats);
    }

    /**
     * Optional integration: source membership is owned by DRESearch's profiles.
     *
     * @return array<array<string, mixed>>|null
     */
    private function fromSearchProfiles(?int $siteId): ?array
    {
        try {
            $services = $this->services();
            $service = 'DRESearch\Search\CorpusCounts';
            if (!$services->has($service)) return null;
            $stats = $services->get($service)->forSite($siteId);
            if ($stats === null) return null;
            if (!is_array($stats)) throw new \UnexpectedValueException('Invalid corpus counts');
            foreach ($stats as $stat) {
                if (!is_array($stat) || !isset($stat['k'], $stat['n']) || !is_string($stat['k']) || !is_numeric($stat['n'])) {
                    throw new \UnexpectedValueException('Invalid corpus count');
                }
            }
            return $stats;
        } catch (\Throwable $e) {
            $this->reportFailure('search-counts', $e);
            return null;
        }
    }

    /** Rate-limited operational diagnostics, without metadata or visitor input. */
    private function reportFailure(string $stage, \Throwable $error, string $detail = ''): void
    {
        try {
            $this->getView()->IntegrationWarning($this->getView()->currentSite(), 'statistics ' . $stage, $error, $detail);
        } catch (\Throwable $ignored) { /* Diagnostics must not prevent rendering. */ }
    }

    /** `dre_stats_v11_3`, or `dre_stats_v11_x` with no site. */
    private static function statsKey(int $version, ?int $siteId): string
    {
        return sprintf('dre_stats_v%d_%s', $version, $siteId ?: 'x');
    }

    /**
     * Delete what earlier theme versions cached for this site: the stats keys
     * of every CACHE_VERSION before the current one and their retry markers,
     * the earlier item-set maps and the per-stage warning markers (now
     * IntegrationWarning's one row).
     */
    private function pruneLegacyKeys(?int $siteId): void
    {
        $settings = $this->settings();
        if (!$settings) {
            return;
        }
        $keys = ['dre_stats_warning_search-counts', 'dre_stats_warning_api-counts'];
        for ($version = 1; $version < self::SET_IDS_VERSION; $version++) {
            $keys[] = 'dre_stats_set_ids_v' . $version;
        }
        for ($version = self::FIRST_PRUNED_VERSION; $version < self::CACHE_VERSION; $version++) {
            $key = self::statsKey($version, $siteId);
            $keys[] = $key;
            $keys[] = $key . '_retry';
        }
        try {
            foreach ($keys as $key) {
                $settings->delete($key);
            }
        } catch (\Throwable $e) {
            // Housekeeping only; the counts do not depend on it.
        }
    }

    /**
     * The application's services, reached through the current site. The helper
     * plugin manager's getServiceLocator() is deprecated in laminas-servicemanager
     * 3 and raises E_USER_DEPRECATED on every call.
     *
     * @return \Laminas\ServiceManager\ServiceLocatorInterface
     */
    private function services()
    {
        $site = $this->getView()->currentSite();
        if (!$site) {
            throw new \RuntimeException('Statistics need a current site.');
        }
        return $site->getServiceLocator();
    }

    /**
     * Counts are shared across locales; labels belong to the current request.
     *
     * @param array<array<string, mixed>> $stats
     * @return array<array<string, mixed>>
     */
    private function localize(array $stats): array
    {
        $translate = $this->getView()->plugin('translate');
        foreach ($stats as &$stat) {
            $stat['l'] = $translate((string) (self::METRICS[$stat['k'] ?? '']['label'] ?? $stat['l'] ?? ''));
        }
        unset($stat);
        return $stats;
    }

    // ------------------------------------------------------------------ cache

    /** @return \Omeka\Settings\SettingsInterface|null */
    private function settings()
    {
        try {
            return $this->services()->get('Omeka\Settings');
        } catch (\Throwable $e) {
            // An unavailable service, a deprecation-as-exception dev config, even
            // an undefined-method Error — none of it may take the home page down.
            return null;
        }
    }

    /** @return array<mixed>|null */
    private function readCache(string $key, int $ttl = self::TTL): ?array
    {
        $settings = $this->settings();
        if (!$settings) {
            return null;
        }
        try {
            $cached = json_decode((string) $settings->get($key, ''), true);
            if (is_array($cached)
                && isset($cached['t'], $cached['stats'])
                && is_array($cached['stats'])
                && (time() - (int) $cached['t']) < $ttl
            ) {
                return $cached['stats'];
            }
        } catch (\Throwable $e) {
            return null;
        }
        return null;
    }

    /** @param array<mixed> $stats */
    private function writeCache(string $key, array $stats): void
    {
        $settings = $this->settings();
        if (!$settings) {
            return;
        }
        try {
            $settings->set($key, json_encode(['t' => time(), 'stats' => $stats]));
        } catch (\Throwable $e) {
            // A cache write failure is not worth a page error; recompute next time.
        }
    }

    // ---------------------------------------------------------- source: API

    /**
     * The theme's own counts — a smaller set, no subtitles. 'k' selects the
     * Lucide glyph in the banner template.
     *
     * @return list<array{k: string, l: string, n: int, s: string}>|null
     */
    private function fromApi(?int $siteId): ?array
    {
        try {
            $view = $this->getView();
            $api = $view->api();


            // Exact template-label predicates avoid hydrating the template catalogue.
            // Resolve only the public item-set titles METRICS counts by set.
            // The key is versioned with that title list: a mapping cached before a
            // title was added would count it as 0 until the entry expired.
            $setIdsKey = 'dre_stats_set_ids_v' . self::SET_IDS_VERSION;
            $setId = $this->readCache($setIdsKey, 86400);
            if (null === $setId) {
                $setId = [];
                foreach (array_column(self::METRICS, 'set') as $title) {
                    $setId[$title] = [];
                    $page = 1;
                    do {
                        $response = $api->search('item_sets', [
                            'is_public' => true,
                            'property' => [['property' => 'dcterms:title', 'type' => 'eq', 'text' => $title]],
                            'page' => $page,
                            'per_page' => 100,
                        ]);
                        $sets = $response->getContent();
                        foreach ($sets as $set) {
                            $setId[$title][] = $set->id();
                        }
                        ++$page;
                    } while ($sets && ($page - 1) * 100 < $response->getTotalResults());
                }
                $this->writeCache($setIdsKey, $setId);
            }

            $total = function (array $query) use ($api, $siteId) {
                if ($siteId) {
                    $query['site_id'] = $siteId;
                }
                $query['limit'] = 0;
                $query['is_public'] = true;
                return (int) $api->search('items', $query)->getTotalResults();
            };
            // The fallback finds its corpora by template label and item-set
            // title, so a renamed template or set reads as 0 records with no
            // other sign. What found nothing is named in one rate-limited log
            // line (IntegrationWarning: once an hour, as the cache recomputes).
            $nothing = [];
            $byTemplate = function (string $label) use ($total, &$nothing) {
                $n = $total(['resource_template_label' => $label]);
                if ($n === 0) $nothing[] = 'template "' . $label . '"';
                return $n;
            };
            $bySet = function (string $label) use ($setId, $total, &$nothing) {
                if (empty($setId[$label])) {
                    $nothing[] = 'item set "' . $label . '" (no public set has this title)';
                    return 0;
                }
                $n = $total(['item_set_id' => $setId[$label]]);
                if ($n === 0) $nothing[] = 'item set "' . $label . '"';
                return $n;
            };

            $stats = [];
            foreach (self::METRICS as $key => $metric) {
                $n = isset($metric['set']) ? $bySet($metric['set']) : $byTemplate($metric['template']);
                $stats[] = ['k' => $key, 'l' => $metric['label'], 'n' => $n, 's' => ''];
            }
            if ($nothing && $this->isAmiraSite()) {
                $this->reportFailure('api-counts empty', new \UnderflowException('No records'),
                    'the fallback found no public records for ' . implode(', ', $nothing) . '; was a template or item set renamed?');
            }
            return $stats;
        } catch (\Throwable $e) {
            $this->reportFailure('api-counts', $e);
            return null;
        }
    }

    /**
     * Whether the current site is AMIRA, in any language (or has no slug, as in minimal unit
     * test doubles). Sub-sites such as ICDL do not carry AMIRA's templates and
     * item sets, so zero counts there are expected rather than an error.
     */
    private function isAmiraSite(): bool
    {
        try {
            $site = $this->getView()->currentSite();
            if (!$site || !method_exists($site, 'slug')) {
                return true;
            }
            return SiteChrome::describes($site, $this->getView());
        } catch (\Throwable $e) {
            return true;
        }
    }
}
