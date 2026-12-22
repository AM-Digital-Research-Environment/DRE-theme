<?php
namespace OmekaTheme\Helper;

require_once __DIR__ . '/SiteChrome.php';

use Laminas\View\Helper\AbstractHelper;

/**
 * The languages the current page can be read in, for the language switcher
 * (view/common/language-switcher.phtml): this site and the sites the
 * Internationalisation module groups with it. Empty without the module, or on
 * a site without a translation, and then nothing is printed.
 *
 * The module's `languageList` helper supplies the address of the page in each
 * site. Two of its answers would mislead a reader, and are replaced by the
 * other site's home page:
 *
 * - on a page that does not exist it fails or lists nothing, so a reader of a
 *   404 could not change language;
 * - for a page without a translation it returns the address of the page being
 *   read, so the link would lead nowhere.
 */
final class SiteLanguages extends AbstractHelper
{
    /** @var array<string, list<array{lang: string, code: string, name: string, url: string, current: bool, counterpart: bool}>> */
    private array $languages = [];

    /**
     * @param \Omeka\Api\Representation\SiteRepresentation|null $site the current site when omitted
     * @return list<array{lang: string, code: string, name: string, url: string, current: bool, counterpart: bool}>
     *         `lang` is a BCP 47 tag; `counterpart` is whether `url` is this
     *         same page in that language, rather than the site's home page
     */
    public function __invoke($site = null): array
    {
        $view = $this->getView();
        // The header of every page asks, the error pages included: a failure
        // here must cost the switcher, not the page.
        try {
            if (!$view->getHelperPluginManager()->has('languageList')) {
                return [];
            }
            $site = $site ?: $view->currentSite();
            if (!$site) {
                return [];
            }
            $slug = (string) $site->slug();
            return $this->languages[$slug] ??= $this->resolve($slug);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** @return list<array{lang: string, code: string, name: string, url: string, current: bool, counterpart: bool}> */
    private function resolve(string $slug): array
    {
        $view = $this->getView();
        // Only the sites the visitor may see, and only those with a locale of
        // their own: the module leaves the others out of `locale_sites`.
        $group = SiteChrome::groupOf($slug, (array) $view->languageList('site_groups'));
        $locales = array_intersect_key((array) $view->languageList('locale_sites'), array_flip($group));
        if (count($locales) < 2 || !isset($locales[$slug])) {
            return [];
        }

        $urls = [];
        try {
            foreach ((array) $view->languageList('current_page') as $entry) {
                $urls[(string) ($entry['site'] ?? '')] = (string) ($entry['url'] ?? '');
            }
        } catch (\Throwable $e) {
            // No page to translate: every link leads to a home page.
        }

        $languages = [];
        foreach ($locales as $siteSlug => $locale) {
            $siteSlug = (string) $siteSlug;
            $url = $urls[$siteSlug] ?? '';
            $current = $siteSlug === $slug;
            $counterpart = $url !== '' && ($current || $url !== ($urls[$slug] ?? ''));
            $lang = str_replace('_', '-', (string) $locale);
            $languages[] = [
                'lang' => $lang,
                'code' => mb_strtoupper(strtok($lang, '-') ?: $lang),
                'name' => self::nameOf($lang),
                'url' => $counterpart ? $url : (string) $view->url('site', ['site-slug' => $siteSlug]),
                'current' => $current,
                'counterpart' => $counterpart,
            ];
        }
        return $languages;
    }

    /** A language's name in that language, capitalised: "English", "Français". */
    private static function nameOf(string $lang): string
    {
        $name = class_exists(\Locale::class) ? (string) \Locale::getDisplayLanguage($lang, $lang) : $lang;
        return mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
    }
}
