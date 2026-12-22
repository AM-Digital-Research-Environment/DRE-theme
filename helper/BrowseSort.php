<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * The sort options an item list offers a visitor.
 *
 * Core builds the list from every sortable column, and the Numeric Data Types
 * module adds one entry per numeric property and data type: an item-set page
 * offered 25 options, from "Date Valid (numeric:interval)" to "page end
 * (numeric:integer)", most of them empty for the records listed. The visitor's
 * list keeps Title, the dates a reader sorts by (`dcterms:date`,
 * `dcterms:issued`, `dcterms:created`, as timestamps, under their plain
 * label) and the date a record was added. A sort already in the URL still
 * works; it is only not offered.
 *
 * The record ID is never offered as such. Omeka S 4.3 sorts public item lists
 * by it unless the site says otherwise, and labels that sort "Custom (id)":
 * records are numbered as they are added, so it is shown as "Date added". Item
 * sets have no sorts of their own in core; without one they keep the order the
 * site's administrator gave them.
 *
 * Numeric Data Types adds its sorts from the `view.sort-selector` event, which
 * core fires inside renderSortSelector() — after any list a theme passes in.
 * selector() therefore fires the event itself and curates what comes back.
 *
 * Properties are looked up by term, once per request, so the theme pins no
 * property ids.
 */
final class BrowseSort extends AbstractHelper
{
    public const DATE_TERMS = ['dcterms:date', 'dcterms:issued', 'dcterms:created'];

    /** @var array<int,string>|null property id => label */
    private ?array $dateProperties = null;

    /** The helper itself: templates call `$this->plugin('BrowseSort')->selector()`. */
    public function __invoke(): self
    {
        return $this;
    }

    /**
     * The sort form for a list, as core's renderSortSelector() builds it but
     * with the curated options; core's form when no sort is configured.
     */
    public function selector(string $resourceType = 'items'): string
    {
        $view = $this->getView();
        try {
            $config = $view->browse()->getBrowseService()->getSortConfig('public', $resourceType);
            if (!$config) {
                return '';
            }
            $query = $view->params()->fromQuery();
            $fulltext = isset($query['fulltext_search']) && is_string($query['fulltext_search']) && trim($query['fulltext_search']) !== '';
            if ($fulltext) {
                $config[''] = 'Relevance'; // @translate
            }
            $params = [
                'sortConfig' => $config,
                'sortByQuery' => (isset($query['sort_by_default']) && $fulltext) ? '' : $view->params()->fromQuery('sort_by'),
                'sortOrderQuery' => (isset($query['sort_order_default']) && $fulltext) ? 'desc' : $view->params()->fromQuery('sort_order'),
            ];
            $result = $view->trigger('view.sort-selector', $params, true);
            $args = (is_array($result) || $result instanceof \ArrayObject) ? (array) $result : $params;
            $offered = (array) ($args['sortConfig'] ?? []);
            if ($resourceType === 'item_sets') {
                $offered += ['title' => 'Title', 'created' => 'Created'];
            }
            $sorts = self::curate($offered, $this->dateProperties ??= $this->findDateProperties());
            if ($resourceType === 'item_sets') {
                // Core's item-set list applies no default sort: no sort_by, or an
                // empty one, is the order set in the site's admin.
                $default = 'Default order'; // @translate
                $sorts = ['' => $default] + $sorts;
                $args['sortByQuery'] = (string) ($args['sortByQuery'] ?? '');
            }
            if (($args['sortByQuery'] ?? null) === 'id' && !isset($sorts['id']) && isset($sorts['created'])) {
                $args['sortByQuery'] = 'created';
            }
            foreach ($sorts as $key => $label) {
                $sorts[$key] = $view->translate($label);
            }
            $args['sortConfig'] = $sorts;
            return (string) $view->partial('common/sort-selector', $args);
        } catch (\Throwable $e) {
            return (string) $view->browse()->renderSortSelector($resourceType);
        }
    }

    /**
     * Title first, then the reader's dates, then the date added; the resource
     * class (one class per list here) and every other numeric sort dropped. The
     * record ID stands in for the date added where that is not offered.
     *
     * @param array<string,string> $config Sort key => label, as core builds it.
     * @param array<int,string> $dateProperties Property id => label.
     * @return array<string,string>
     */
    public static function curate(array $config, array $dateProperties): array
    {
        $title = $dates = $rest = [];
        foreach ($config as $key => $label) {
            $key = (string) $key;
            if ($key === 'resource_class_label' || ($key === 'id' && isset($config['created']))) {
                continue;
            }
            if (str_starts_with($key, 'numeric:')) {
                if (preg_match('~^numeric:timestamp:(\d+)$~', $key, $m) && isset($dateProperties[(int) $m[1]])) {
                    $dates[$key] = $dateProperties[(int) $m[1]];
                }
                continue;
            }
            if ($key === 'title') {
                $title[$key] = $label;
            } elseif ($key === 'created' || $key === 'id') {
                $rest[$key] = 'Date added'; // @translate
            } else {
                $rest[$key] = $label;
            }
        }
        // Keep the reader's dates in DATE_TERMS order, not the column order.
        $ordered = [];
        foreach (array_keys($dateProperties) as $id) {
            if (isset($dates['numeric:timestamp:' . $id])) {
                $ordered['numeric:timestamp:' . $id] = $dates['numeric:timestamp:' . $id];
            }
        }
        return $title + $ordered + $rest;
    }

    /** @return array<int,string> */
    private function findDateProperties(): array
    {
        $out = [];
        try {
            $api = $this->getView()->api();
            foreach (self::DATE_TERMS as $term) {
                $property = $api->searchOne('properties', ['term' => $term])->getContent();
                if ($property) {
                    $out[(int) $property->id()] = (string) $property->label();
                }
            }
        } catch (\Throwable $e) {
            return [];
        }
        return $out;
    }
}
