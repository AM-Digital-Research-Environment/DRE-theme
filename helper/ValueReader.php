<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * How the theme reads a value, written once.
 *
 * The record helpers (RecordAccess, RecordApparatus, RecordIdentifiers,
 * RecordLinkedData, ProjectCollections) each used to carry their own copy of
 * these rules, and the copies had drifted: only one bare-DOI reader accepted a
 * `doi:` prefix, two URL normalisers disagreed on `www.`, and a linked value
 * was recognised by its type in one place and by its linked resource in
 * another. Casting a linked value to string yields the linked item's URL,
 * which is how the rail once printed `https://…/item/10297` where the licence
 * should read "CC-BY-NC-SA-4.0"; entry() is the one place that knows.
 *
 * Every reading method is static and degrades to '' / [] / null rather than
 * throwing: one malformed value must not cost the reader the page. The other
 * helpers require this file directly, so it is loaded whether or not anything
 * has asked for the plugin; as a plugin (`$this->ValueReader()`) it returns
 * itself, for valueLang(), the one method that needs the view.
 */
final class ValueReader extends AbstractHelper
{
    /**
     * Properties several record helpers read, named once. MongoDB2OmekaS writes
     * the project link, the collection code and a person's staff page here.
     */
    public const IS_PART_OF = 'dcterms:isPartOf';
    public const DRE_ID = 'dre:id';
    public const HAS_URL = 'fabio:hasURL';

    public function __invoke(): self
    {
        return $this;
    }

    /**
     * The `lang` a template passes to displayTitle() and value(): the page
     * language and untagged values when the site setting "Filter values based
     * on site locale" is on, null (every language) otherwise. Outside a site
     * request there is no site setting to read, so nothing is filtered.
     *
     * @return list<string>|null
     */
    public function valueLang(): ?array
    {
        $view = $this->getView();
        try {
            $filter = $view->status()->isSiteRequest() && (bool) $view->siteSetting('filter_locale_values');
            return $filter ? [(string) $view->lang(), ''] : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Every value of a property, [] when there is none or it cannot be read.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param array<string, mixed> $options passed to value(), with `all` set
     * @return list<\Omeka\Api\Representation\ValueRepresentation>
     */
    public static function values($resource, string $term, array $options = []): array
    {
        try {
            $values = $resource->value($term, ['all' => true] + $options) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
        return is_array($values) ? array_values($values) : [];
    }

    /**
     * What a reader sees of a value: a linked value shows its record's title
     * and links to it, a URI its label or else the URI itself, a literal its
     * text. null when there is nothing to show, or, with $linksOnly, when the
     * value links to no record.
     *
     * @param \Omeka\Api\Representation\ValueRepresentation $value
     * @return array{label: string, href: string, resource: \Omeka\Api\Representation\AbstractResourceEntityRepresentation|null}|null
     */
    public static function entry($value, bool $linksOnly = false): ?array
    {
        try {
            $linked = $value->valueResource();
            if ($linked) {
                $label = trim((string) $linked->displayTitle());
                $href = (string) $linked->url();
            } elseif ($linksOnly) {
                return null;
            } elseif ('uri' === (string) $value->type()) {
                $rawUri = (string) $value->uri();
                $href = self::safeHref($rawUri);
                $label = trim((string) $value) ?: trim($rawUri);
            } else {
                $label = trim((string) $value);
                $href = '';
            }
        } catch (\Throwable $e) {
            return null;
        }
        return $label === '' ? null : ['label' => $label, 'href' => $href, 'resource' => $linked ?: null];
    }

    /**
     * entry() for every value of a property, as `{label, href}` rows without
     * the linked resource. The one place a property becomes a list of labelled
     * links: a caller that needs more per row (a staff page, a gloss) passes
     * $extra, which receives the entry (with its resource) and the value and
     * returns the keys to add.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param (callable(array{label: string, href: string, resource: \Omeka\Api\Representation\AbstractResourceEntityRepresentation|null}, \Omeka\Api\Representation\ValueRepresentation): array<string, string>)|null $extra
     * @return list<array<string, string>>
     */
    public static function entries($resource, string $term, bool $linksOnly = false, ?callable $extra = null): array
    {
        $out = [];
        foreach (self::values($resource, $term) as $value) {
            $entry = self::entry($value, $linksOnly);
            if ($entry === null) {
                continue;
            }
            $row = ['label' => $entry['label'], 'href' => $entry['href']];
            if ($extra !== null) {
                $row += $extra($entry, $value);
            }
            $out[] = $row;
        }
        return $out;
    }

    /**
     * The first value of a property as trimmed text, '' when there is none.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     */
    public static function firstLiteral($resource, string $term): string
    {
        try {
            $value = $resource->value($term);
            return $value ? trim((string) $value) : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * A record's title as the page prints it. A media nobody titled answers
     * displayTitle() with its source, which for an embed or an image held
     * elsewhere is a web address: no heading, link or label for a reader. Such
     * a media is named by its alt text, else by the item it belongs to, with
     * its place among the item's media when there are several.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param list<string>|string|null $lang as for displayTitle()
     */
    public static function title($resource, $lang = null): string
    {
        $title = trim((string) $resource->displayTitle(null, $lang));
        if (!self::isMedia($resource) || ($title !== '' && !self::isAddress($title))) {
            return $title;
        }
        $alt = self::altText($resource);
        if ($alt !== '') {
            return $alt;
        }
        try {
            $item = $resource->item();
            $name = trim((string) $item->displayTitle(null, $lang));
            if ($name === '') {
                return $title;
            }
            $place = self::placeOf($resource, $item);
            return $place === null ? $name : $name . ' (' . $place . ')';
        } catch (\Throwable $e) {
            return $title;
        }
    }

    /**
     * By what only a media can answer, so the tests' stand-ins count as one.
     *
     * @param object $resource
     * @phpstan-assert-if-true \Omeka\Api\Representation\MediaRepresentation $resource
     */
    private static function isMedia($resource): bool
    {
        return method_exists($resource, 'ingester');
    }

    /**
     * What a reader sees of a property's first value (entry()'s label), ''
     * without one. For the settings that name a property to print on a card:
     * a linked value cast to string is the linked record's URL.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param list<string>|string|null $lang
     */
    public static function label($resource, string $term, $lang = null): string
    {
        try {
            $value = $resource->value($term, ['lang' => $lang]);
        } catch (\Throwable $e) {
            return '';
        }
        return is_object($value) ? (self::entry($value)['label'] ?? '') : '';
    }

    /**
     * A card's heading: the site's "browse heading" property when it has a
     * value, else the title.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $resource
     * @param list<string>|string|null $lang
     */
    public static function heading($resource, ?string $term, $lang = null): string
    {
        return ($term ? self::label($resource, $term, $lang) : '') ?: self::title($resource, $lang);
    }

    /**
     * A media's place among its item's, from 1; null when it is the only one.
     * Remembered per item: a list of an item's media asks for each in turn.
     *
     * @param \Omeka\Api\Representation\AbstractResourceEntityRepresentation $media
     * @param \Omeka\Api\Representation\ItemRepresentation $item
     */
    private static function placeOf($media, $item): ?int
    {
        static $places = [];
        $id = $media->id();
        if (!isset($places[$item->id()][$id])) {
            $ids = array_map(fn ($sibling) => $sibling->id(), array_values($item->media()));
            $places[$item->id()] = array_combine($ids, array_keys($ids));
        }
        $all = $places[$item->id()];
        return count($all) > 1 && isset($all[$id]) ? $all[$id] + 1 : null;
    }

    /**
     * Whether a URI value's text already spells out where it leads: it has no
     * label, or its label is an address or the end of the URI (a bare DOI).
     *
     * @param \Omeka\Api\Representation\ValueRepresentation $value
     */
    public static function isBareAddress($value): bool
    {
        try {
            $label = trim((string) $value->value());
        } catch (\Throwable $e) {
            return false;
        }
        return $label === '' || self::isAddress($label) || str_ends_with((string) $value->uri(), $label);
    }

    /** Whether a text is only a web address (`https://…`, `//host/…`, `www.…`). */
    public static function isAddress(string $text): bool
    {
        return (bool) preg_match('~^(?:(?:[a-z][a-z0-9+.-]*:)?//|www\.)\S+$~i', trim($text));
    }

    /**
     * A media's alt text as core resolves it: its own, else the value of the
     * installation's "alt text property" (MediaRepresentation::altTextResolved),
     * read as a label like any other value, so a linked value gives its title
     * and not its URL. '' when there is none; the caller picks the fallback.
     *
     * @param \Omeka\Api\Representation\MediaRepresentation $media
     */
    public static function altText($media): string
    {
        try {
            $alt = method_exists($media, 'altTextResolved') ? $media->altTextResolved() : $media->altText();
        } catch (\Throwable $e) {
            return '';
        }
        if (is_object($alt)) {
            return self::entry($alt)['label'] ?? '';
        }
        return trim((string) $alt);
    }

    /**
     * The web address a value holds: a URI value's URI, or a literal that is
     * itself an http(s) URL. With $doi, a bare DOI (`10.x/…`, `doi:10.x/…`)
     * becomes its doi.org link. '' otherwise.
     *
     * @param \Omeka\Api\Representation\ValueRepresentation $value
     */
    public static function url($value, bool $doi = false): string
    {
        try {
            $text = trim('uri' === (string) $value->type() ? (string) $value->uri() : (string) $value);
        } catch (\Throwable $e) {
            return '';
        }
        if (self::isHttpUrl($text)) {
            return $text;
        }
        return $doi ? self::doiUrl($text) : '';
    }

    public static function isHttpUrl(string $text): bool
    {
        return (bool) preg_match('~^https?://\S+$~i', $text);
    }

    /**
     * A web address safe to put in an HTML `href`: `http://` or `https://`, or
     * (with $allowRelative) a single-slash site-relative path (`/page/…`).
     * Rejects `javascript:`, `data:`, `vbscript:`, protocol-relative `//host`,
     * control characters and bare non-URL text, returning ''.
     */
    public static function safeHref(string $url, bool $allowRelative = false): string
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed)) {
            return '';
        }
        if (self::isHttpUrl($trimmed)) {
            return $trimmed;
        }
        if ($allowRelative && preg_match('~^/(?!/)\S*$~', $trimmed)) {
            return $trimmed;
        }
        return '';
    }

    /** `10.1234/x` or `doi:10.1234/x` → `https://doi.org/10.1234/x`; anything else ''. */
    public static function doiUrl(string $text): string
    {
        $doi = (string) preg_replace('/^doi:\s*/i', '', trim($text));
        return preg_match('~^10\.\d{4,9}/\S+$~', $doi) ? 'https://doi.org/' . $doi : '';
    }

    /**
     * One key per identifier: scheme, host case, `www.`, `dx.` and a trailing
     * slash do not make two links different (http://dx.doi.org/10.1/X and
     * https://doi.org/10.1/x are one DOI). Only a DOI's path ignores case:
     * elsewhere /watch?v=AbC and /watch?v=abc are two copies, so the path and
     * query keep theirs.
     */
    public static function comparableUrl(string $href): string
    {
        $rest = (string) preg_replace('~^https?://(?:dx\.|www\.)?~i', '', rtrim(trim($href), '/'));
        $cut = strcspn($rest, '/?#');
        $host = strtolower(substr($rest, 0, $cut));
        $path = substr($rest, $cut);
        return $host . ($host === 'doi.org' ? strtolower($path) : $path);
    }

    /**
     * The key of $hosts that a URL's host is, or is a subdomain of
     * (sws.geonames.org matches geonames.org); `www.` is ignored. null for
     * none.
     *
     * @param array<string, mixed> $hosts keyed by host
     */
    public static function matchHost(string $href, array $hosts): ?string
    {
        $host = self::host($href);
        if ($host === '') {
            return null;
        }
        foreach (array_keys($hosts) as $known) {
            if ($host === $known || str_ends_with($host, '.' . $known)) {
                return (string) $known;
            }
        }
        return null;
    }

    /** A URL's host without `www.`, '' when it has none. */
    public static function host(string $href): string
    {
        return (string) preg_replace('~^www\.~', '', strtolower((string) parse_url($href, PHP_URL_HOST)));
    }
}
