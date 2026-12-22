<?php
namespace OmekaTheme\Helper;

use Laminas\View\Helper\AbstractHelper;

/**
 * Is the current request the site's home page?
 *
 * This detection used to live inline in view/layout/layout.phtml, which meant
 * only the layout could ask the question. It now has two callers that must
 * agree:
 *
 *   • common/banner.phtml — the home masthead carries the page <h1>.
 *   • common/block-layout/page-title.phtml — which has to stand down on the
 *     home page. It cannot read the layout's local $isHome (Omeka
 *     renders the content before the layout), so it asks this helper instead.
 *
 * Detected from the request path — the home page is served at the site root
 * (e.g. /s/amira, or / for a site that DRE Site URLs serves at the root of a
 * host) or at its own slug (/s/amira/page/<homepage-slug>). This
 * avoids the MVC route match (the `status` view helper does not expose
 * getRouteMatch()) and is wrapped so a detection hiccup can never take a page
 * down: it just answers "not home", i.e. the pre-masthead layout.
 *
 * The answer is memoised per request: the layout and every page-title block ask
 * the same question, and parse_url() on each is pointless work.
 */
final class IsHomePage extends AbstractHelper
{
    private ?bool $isHome = null;

    public function __invoke(): bool
    {
        if (null !== $this->isHome) {
            return $this->isHome;
        }

        $this->isHome = false;

        try {
            $view = $this->getView();
            $site = $view->currentSite();
            if (!$site) {
                return $this->isHome;
            }

            // Without the trailing slash, so the root of a host is '' and its
            // home page '/page/<slug>'; null only for a URL that cannot be parsed.
            $currentPath = self::path((string) $view->serverUrl(true));
            $sitePath    = self::path((string) $site->url());
            if ($currentPath === null || $sitePath === null) {
                return $this->isHome;
            }

            if ($currentPath === $sitePath) {
                $this->isHome = true; // site root
            } elseif (str_starts_with($currentPath, $sitePath . '/page/')) {
                // Omeka's own rule for where the site root leads: the page
                // chosen as home page, else the first page of the menu. A site
                // copied for a translation can lack the choice.
                $homepage = method_exists($site, 'homepage') ? $site->homepage() : null;
                if (!$homepage && method_exists($site, 'linkedPages')) {
                    $linkedPages = $site->linkedPages();
                    $homepage = reset($linkedPages);
                }
                $this->isHome = $homepage && $currentPath === $sitePath . '/page/' . $homepage->slug();
            }
        } catch (\Throwable $e) {
            $this->isHome = false;
        }

        return $this->isHome;
    }

    private static function path(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        return $path === false ? null : rtrim((string) $path, '/');
    }
}
