<?php
/**
 * view/layout/layout.phtml renders on every request, so an undefined method or
 * a warning in it is a site-wide 500. These checks render the real layout,
 * with the real header, banner, footer and shortlist partials and the real
 * IsHomePage, PwaManifest, BrandPalette, CollectionStats and DreSearchUrl
 * helpers. Only Omeka's own view helpers are stubbed.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/support/ThemeView.php';
require_once __DIR__ . '/support/Navigation.php';

use OmekaTheme\Helper\SiteChrome;

$failures = [];
$checks = 0;

/** A stringable stand-in for Omeka's head/inline helpers and HtmlElement. */
class LayoutStack implements Countable
{
    public array $files = [];
    /** Stylesheet URL → media, with Laminas' default for one that names none. */
    public array $stylesheets = [];
    public array $attributes = [];
    public function __construct(private string $kind = 'stack') {}
    public function count(): int { return count($this->files); }
    public function __call(string $name, array $args)
    {
        if ($name === 'prependFile') array_unshift($this->files, $args[0]);
        elseif ($name === 'appendFile') $this->files[] = $args[0];
        elseif ($name === 'prependStylesheet' || $name === 'appendStylesheet') $this->stylesheets[$args[0]] = $args[1] ?? 'screen';
        elseif ($name === 'setAttribute') $this->attributes[$args[0]] = (string) $args[1];
        elseif ($name === 'appendAttribute') $this->attributes[$args[0]] = trim(($this->attributes[$args[0]] ?? '') . ' ' . $args[1]);
        return $this;
    }
    public function __toString(): string
    {
        if ($this->kind === 'script') {
            return implode("\n", array_map(fn($file) => '<script src="' . htmlspecialchars($file) . '"></script>', $this->files));
        }
        if ($this->kind !== 'stack') {
            $attributes = '';
            foreach ($this->attributes as $name => $value) $attributes .= ' ' . $name . '="' . htmlspecialchars($value) . '"';
            return '<' . $this->kind . $attributes . '>';
        }
        return '';
    }
}

/** Laminas' HeadTitle, as far as the layout uses it: APPEND, PREPEND, SET, separator. */
class LayoutHeadTitle
{
    public array $items = [];
    public string $separator = '';
    public function __invoke($title = null, $setType = null): self
    {
        $title = (string) $title;
        if ($title === '') return $this;
        if ($setType === 'SET') $this->items = [$title];
        elseif ($setType === 'PREPEND') array_unshift($this->items, $title);
        else $this->items[] = $title;
        return $this;
    }
    public function setSeparator(string $separator): self { $this->separator = $separator; return $this; }
    public function append($title): self { return $this('' . $title); }
    public function text(): string { return implode($this->separator, $this->items); }
    public function __toString(): string { return '<title>' . htmlspecialchars($this->text()) . '</title>'; }
}

class LayoutTestView extends ThemeTestView
{
    public string $content = '<p>Page content</p>';
    public string $requestUrl = 'https://theme.test/s/a/page/about';
    public ?LayoutHeadTitle $title = null;
    public array $elements = [];
    public ?LayoutStack $inline = null;
    public ?LayoutStack $head = null;
    public ?LayoutStack $links = null;
    public function inlineScript(): LayoutStack { return $this->inline ??= new LayoutStack('script'); }
    public function headScript(): LayoutStack { return $this->head ??= new LayoutStack('script'); }
    public function htmlElement(string $tag): LayoutStack { return $this->elements[$tag] ??= new LayoutStack($tag); }
    public function serverUrl($requestUri = null): string { return $this->requestUrl; }
}

$settings = new class {
    public array $values = [];
    public function get(string $key, $default = null) { return $this->values[$key] ?? $default; }
    public function set(string $key, $value): void { $this->values[$key] = $value; }
};
$services = new class($settings) {
    public function __construct(private object $settings) {}
    public function has(string $name): bool { return $name === 'Omeka\Settings'; }
    public function get(string $name): object { return $this->settings; }
};
$site = new class($services) extends ThemeNavSite {
    public function __construct(private object $services) {}
    public function slug() { return 'a'; }
    public function homepage() { return null; }
    public function getServiceLocator() { return $this->services; }
};

$render = function (array $themeSettings = [], string $requestUrl = 'https://theme.test/s/a/page/about', array $settingsValues = [], array $callbacks = []) use ($site, $settings): array {
    $view = new LayoutTestView();
    $view->requestUrl = $requestUrl;
    $view->themeSettings = $themeSettings;
    $view->settings = $settingsValues;
    $chain = new LayoutStack();
    $view->links = $chain;
    foreach (['headMeta', 'headLink', 'headStyle'] as $helper) $view->callbacks[$helper] = fn() => $chain;
    // The content template has already prepended its title (pageTitle() does),
    // as it would have when Omeka renders the layout.
    $view->title = new LayoutHeadTitle();
    $view->title->__invoke('About', 'PREPEND');
    $view->callbacks['headTitle'] = fn($title = null, $setType = null) => ($view->title)($title, $setType);
    $view->callbacks['userBar'] = fn() => '';
    $view->callbacks['jsTranslate'] = fn() => '';
    $view->callbacks['doctype'] = fn() => '<!DOCTYPE html>';
    $view->callbacks['currentSite'] = fn() => $site;
    $view->callbacks['url'] = fn($route, $params = [], $options = []) => '/s/a/' . ($params['controller'] ?? $route);
    $view->callbacks['assetUrl'] = fn($file, $module = null) => '/themes/dre/asset/' . $file . '?v=2.33.0';
    $view->callbacks['format'] = fn($number) => number_format((float) $number);
    foreach ($callbacks as $name => $callback) $view->callbacks[$name] = $callback;
    // Fresh statistics each render: the cache lives in the stub settings.
    $settings->values = [];
    $html = $view->render('layout/layout', ['site' => $site]);
    return [$html, $view];
};

try {
    [$html, $view] = $render();
    $doc = new DOMDocument();
    @$doc->loadHTML($html);
    $xpath = new DOMXPath($doc);

    dre_check($failures, $checks, 'an unsaved masthead setting serves the bold brand (tracks theme.ini)',
        ($view->elements['body']->attributes['data-brand'] ?? null) === 'bold');
    dre_check($failures, $checks, 'the default brand seed is Uni-Grün', str_contains($html, '--primary-base: #009260;'));
    $sheets = array_filter($view->links->stylesheets, fn($url) => str_contains($url, 'css/style.css'), ARRAY_FILTER_USE_KEY);
    dre_check($failures, $checks, 'the stylesheet applies to every medium, or its print rules never do',
        array_values($sheets) === ['all'], json_encode($sheets));
    $skipTarget = ltrim((string) $xpath->query('//a[@id="skipnav"]/@href')->item(0)?->nodeValue, '#');
    dre_check($failures, $checks, 'the skip link precedes the header and targets main',
        strpos($html, 'id="skipnav"') < strpos($html, 'class="main-header"')
        && $skipTarget !== '' && $xpath->query('//main[@id="' . $skipTarget . '"]')->length === 1);
    dre_check($failures, $checks, 'the page content renders in #content, inside main',
        str_contains($xpath->query('//main//*[@id="content"]')->item(0)?->textContent ?? '', 'Page content'));
    dre_check($failures, $checks, 'the masthead is inside main, before the content, so the skip link reaches it',
        $xpath->query('//main/*[contains(@class, "site-banner")]/following-sibling::*[@id="content"]')->length === 1
        && $xpath->query('//*[contains(@class, "site-banner")][not(ancestor::main)]')->length === 0);
    $scripts = $view->inline->files;
    dre_check($failures, $checks, 'utils.js runs before every other theme script',
        str_contains($scripts[0] ?? '', 'js/dist/utils.min.js'), implode(', ', $scripts));
    dre_check($failures, $checks, 'the shortlist script loads when the feature is on (default)',
        (bool) array_filter($scripts, fn($file) => str_contains($file, 'js/dist/shortlist.min.js')));
    dre_check($failures, $checks, 'the font preload targets the Spectral weight every page renders',
        str_contains($html, 'spectral-latin-800-normal.woff2') && !str_contains($html, 'spectral-latin-600-normal.woff2'));
    dre_check($failures, $checks, 'an interior page is titled "Page · Site", without the installation title by default',
        $view->title->text() === 'About · Research archive', $view->title->text());
    dre_check($failures, $checks, 'favicons and theme-color render with the PWA on, once each',
        substr_count($html, 'img/pwa/favicon-32.png') === 1 && substr_count($html, 'name="theme-color"') === 2);
    dre_check($failures, $checks, 'PWA is on by default: manifest island and install script render',
        str_contains($html, 'id="dre-pwa-manifest"') && str_contains($html, 'js/dist/pwa-install.min.js'));
    $manifest = $xpath->query('//script[@id="dre-pwa-manifest"]')->item(0);
    dre_check($failures, $checks, 'the manifest island is valid JSON', is_array(json_decode($manifest?->textContent ?? '', true)));
    dre_check($failures, $checks, 'an interior page renders the slim page banner, not the home masthead',
        str_contains($html, 'site-banner--page') && !str_contains($html, 'site-banner--home'));

    [$html, $view] = $render(['masthead_brand' => 'loud', 'primary_color' => 'red; } body { display:none', 'pwa_enable' => 0, 'research_shortlist' => 0]);
    dre_check($failures, $checks, 'an unknown masthead value falls back to bold',
        ($view->elements['body']->attributes['data-brand'] ?? null) === 'bold');
    dre_check($failures, $checks, 'a malformed brand colour cannot inject CSS and falls back to Uni-Grün',
        str_contains($html, '--primary-base: #009260;') && !str_contains($html, 'display:none'));
    dre_check($failures, $checks, 'PWA off: no manifest island and no install script',
        !str_contains($html, 'dre-pwa-manifest') && !str_contains($html, 'pwa-install.min.js'));
    dre_check($failures, $checks, 'PWA off: favicons, the touch icon and theme-color still render',
        str_contains($html, 'img/pwa/favicon-192.png') && str_contains($html, 'img/pwa/favicon-16.png')
        && str_contains($html, 'rel="apple-touch-icon"') && substr_count($html, 'name="theme-color"') === 2);
    dre_check($failures, $checks, 'PWA off: no web-app install metas',
        !str_contains($html, 'apple-mobile-web-app-capable') && !str_contains($html, 'mobile-web-app-capable'));
    dre_check($failures, $checks, 'shortlist off: no script, dialog or header control',
        !array_filter($view->inline->files, fn($file) => str_contains($file, 'shortlist.min.js'))
        && !str_contains($html, 'data-shortlist-dialog') && !str_contains($html, 'data-shortlist-open'));

    $hasAssistant = fn(string $html): bool => str_contains($html, '<script type="module" src="/chat/widget.js"></script>')
        && str_contains($html, '<amira-chat></amira-chat>');
    $signedIn = ['identity' => fn() => new stdClass()];
    $signedOut = ['identity' => fn() => null];
    $address = 'https://theme.test/s/a/page/about';
    [$html] = $render([], $address, [], $signedIn);
    dre_check($failures, $checks, 'the assistant is off by default, signed in or not', !str_contains($html, 'amira-chat'));
    [$html] = $render(['amira_assistant' => 'disabled'], $address, [], $signedIn);
    dre_check($failures, $checks, 'assistant off: nothing of it renders', !str_contains($html, 'amira-chat'));
    [$html] = $render(['amira_assistant' => 'on'], $address, [], $signedIn);
    dre_check($failures, $checks, 'an unknown assistant value counts as off', !str_contains($html, 'amira-chat'));
    [$html] = $render(['amira_assistant' => 'signed_in'], $address, [], $signedOut);
    dre_check($failures, $checks, 'assistant for signed-in users: a visitor gets nothing', !str_contains($html, 'amira-chat'));
    [$html] = $render(['amira_assistant' => 'signed_in'], $address, [], $signedIn);
    dre_check($failures, $checks, 'assistant for signed-in users: a signed-in user gets it', $hasAssistant($html));
    [$html] = $render(['amira_assistant' => 'signed_in']);
    dre_check($failures, $checks, 'without an identity helper the assistant stays hidden and the page renders',
        !str_contains($html, 'amira-chat') && str_contains($html, 'Page content'));
    [$html] = $render(['amira_assistant' => 'everyone'], $address, [], $signedOut);
    dre_check($failures, $checks, 'assistant for everyone: a visitor gets it, once',
        $hasAssistant($html) && substr_count($html, '<amira-chat') === 1);

    [$html] = $render(['primary_color' => '#7A1F5C', 'masthead_brand' => 'quiet']);
    dre_check($failures, $checks, 'a valid custom brand seed is used', str_contains($html, '--primary-base: #7A1F5C;'));
    [$html] = $render(['primary_color' => "#7A1F5C\n"]);
    dre_check($failures, $checks, 'a seed with a trailing newline is not a seed: the default, as BrandPalette sees it',
        str_contains($html, '--primary-base: #009260;'));

    [$html, $view] = $render(['title_installation' => '1'], 'https://theme.test/s/a/page/about', ['installation_title' => 'AMIRA']);
    dre_check($failures, $checks, 'the setting appends the installation title',
        $view->title->text() === 'About · Research archive · AMIRA', $view->title->text());

    [$html, $view] = $render([], 'https://theme.test/s/a/');
    dre_check($failures, $checks, 'the home page is titled with the site title alone, not "Home · Site"',
        $view->title->text() === 'Research archive', $view->title->text());
    dre_check($failures, $checks, 'the site root renders the home masthead and its search',
        str_contains($html, 'site-banner--home') && str_contains($html, 'site-banner__search'));
    dre_check($failures, $checks, 'with no statistics source the masthead renders without a stat band',
        !str_contains($html, 'site-banner__catalogue'));
    dre_check($failures, $checks, 'the home page owns exactly one h1 (the masthead title)',
        substr_count($html, '<h1') === 1 && str_contains($html, '<h1 class="site-banner__title">'));

    // The banner with statistics: linked rows for known metrics, plain rows for
    // unknown keys, and escaped, formatted values. config/amira-pages.php
    // describes the AMIRA site, so the rows link only there.
    $siteWithSlug = fn(string $slug, int $id, ?string $url = null) => new class($services, $slug, $id, $url) extends ThemeNavSite {
        public function __construct(private object $services, private string $siteSlug, private int $siteId, private ?string $siteUrl) {}
        public function id() { return $this->siteId; }
        public function slug() { return $this->siteSlug; }
        public function url() { return $this->siteUrl ?? '/s/' . $this->siteSlug . '/'; }
        public function homepage() { return null; }
        public function getServiceLocator() { return $this->services; }
        public function getPages() {
            $base = '/s/' . $this->siteSlug . '/page/';
            return [new ThemeNavPage('Research', $base . 'research', [new ThemeNavPage('Research items', $base . 'research-items')]),
                new ThemeNavPage('About', $base . 'about')];
        }
    };
    $amira = $siteWithSlug('amira', 1);
    $icdl = $siteWithSlug('icdl', 3);
    $renderBanner = function (object $bannerSite, array $groups = []) use (&$statsSite, $amira): string {
        $banner = new LayoutTestView();
        $banner->settings['internationalisation_site_groups'] = $groups;
        $banner->callbacks['api'] = fn() => new class($amira) {
            public function __construct(private object $amira) {}
            public function searchOne(string $resource, array $query): object {
                $found = $resource === 'sites' && $query === ['slug' => 'amira'] ? $this->amira : null;
                return new class($found) {
                    public function __construct(private ?object $found) {}
                    public function getContent(): ?object { return $this->found; }
                };
            }
        };
        $banner->callbacks['CollectionStats'] = function ($siteId) use (&$statsSite) {
            $statsSite = $siteId;
            return [
                ['k' => 'researchItems', 'l' => 'Research items', 'n' => 3975, 's' => ''],
                ['k' => 'projects', 'l' => 'Projects', 'n' => 0, 's' => ''],
                ['k' => 'mystery', 'l' => '<b>Unknown</b>', 'n' => 7, 's' => 'sub'],
            ];
        };
        $banner->callbacks['currentSite'] = fn() => $bannerSite;
        $banner->callbacks['url'] = fn() => '/s/' . $bannerSite->slug() . '/dre-search';
        $banner->callbacks['assetUrl'] = fn($file) => '/' . $file;
        return $banner->render('common/banner', ['site' => $bannerSite, 'isHome' => true]);
    };
    $statsSite = null;
    $html = $renderBanner($amira);
    dre_check($failures, $checks, 'the masthead counts the current site\'s records, never the installation\'s',
        $statsSite === 1, var_export($statsSite, true));
    dre_check($failures, $checks, 'known metrics link to their authority page with a formatted count',
        // Formatted in the process locale: "3,975", "3 975" or, under POSIX, "3975".
        (bool) preg_match('#<a class="site-banner__entry" href="/s/amira/page/'
            . preg_quote((require dirname(__DIR__) . '/config/amira-pages.php')['statPages']['researchItems'], '#')
            . '">.*?Research items.*?3\D{0,3}975#su', $html));
    dre_check($failures, $checks, 'an unknown metric renders as an unlinked, escaped row',
        str_contains($html, '<div class="site-banner__entry">') && str_contains($html, '&lt;b&gt;Unknown&lt;/b&gt;'));
    dre_check($failures, $checks, 'the AMIRA masthead keeps a metric that counts zero',
        str_contains($html, 'href="/s/amira/page/research-projects"'));

    // DRE Site URLs can serve a site at the root of its host, where its URL is
    // '/': the rows still link, under '/page/…', not '//page/…'.
    $html = $renderBanner($siteWithSlug('amira', 1, '/'));
    dre_check($failures, $checks, 'a site at the root of its host keeps its linked rows',
        str_contains($html, 'href="/page/research-projects"') && !str_contains($html, 'href="//'));

    // A translation of AMIRA shows AMIRA's figures, on its own pages.
    $statsSite = null;
    $french = $siteWithSlug('amira-fr', 9);
    $html = $renderBanner($french, ['amira' => ['amira', 'amira-fr'], 'amira-fr' => ['amira', 'amira-fr']]);
    dre_check($failures, $checks, 'a translated site\'s masthead counts the original\'s records',
        $statsSite === 1, var_export($statsSite, true));
    dre_check($failures, $checks, 'and links them to its own pages',
        str_contains($html, 'href="/s/amira-fr/page/research-projects"') && !str_contains($html, 'href="/s/amira/page/'));

    $statsSite = null;
    $html = $renderBanner($icdl);
    dre_check($failures, $checks, 'another site\'s masthead counts that site', $statsSite === 3, var_export($statsSite, true));
    dre_check($failures, $checks, 'another site\'s masthead links no count to an AMIRA page',
        !str_contains($html, '<a class="site-banner__entry"') && str_contains($html, '<div class="site-banner__entry">'));
    dre_check($failures, $checks, 'another site\'s masthead lists only the corpora it holds',
        str_contains($html, 'Research items') && !str_contains($html, '>Projects<'));

    // The menu is each site's own Omeka navigation; AMIRA's panel copy attaches
    // only on AMIRA, even to a page of another site that shares its slug.
    $renderMenu = function (object $menuSite): string {
        $menu = new LayoutTestView();
        $menu->callbacks['currentSite'] = fn() => $menuSite;
        return $menu->render('common/nav-menu', ['site' => $menuSite, 'navDepth' => 0]);
    };
    $amiraPages = require dirname(__DIR__) . '/config/amira-pages.php';
    $html = $renderMenu($amira);
    dre_check($failures, $checks, 'the AMIRA menu carries its section intro and page description',
        str_contains($html, htmlspecialchars($amiraPages['intros']['research'], ENT_QUOTES))
        && str_contains($html, htmlspecialchars($amiraPages['descriptions']['research-items'], ENT_QUOTES)));
    $html = $renderMenu($icdl);
    dre_check($failures, $checks, 'another site\'s menu shows its own pages without AMIRA\'s copy',
        str_contains($html, 'href="/s/icdl/page/about"') && str_contains($html, '>Research items<')
        && !str_contains($html, 'nav-panel__intro') && !str_contains($html, 'nav-panel__cell-desc'));
    // A translation of AMIRA is AMIRA: the group decides, not the slug.
    $french = $siteWithSlug('amira-fr', 4);
    foreach (['a list' => ['amira', 'amira-fr'], 'an array keyed by slug' => ['amira' => ['x'], 'amira-fr' => ['x']]] as $shape => $group) {
        $menu = new LayoutTestView();
        $menu->settings['internationalisation_site_groups'] = ['amira' => $group, 'amira-fr' => $group];
        dre_check($failures, $checks, "a site grouped with amira is AMIRA (group as {$shape})",
            SiteChrome::describes($french, $menu) && !SiteChrome::describes($icdl, $menu));
    }
    dre_check($failures, $checks, 'without the module only amira is AMIRA',
        SiteChrome::describes($amira, new LayoutTestView()) && !SiteChrome::describes($french, new LayoutTestView()));

    // DRE Search installed but failing: the page still renders, with core search
    // in both header slots, and nothing is printed before the doctype.
    $boom = fn() => throw new RuntimeException('search down');
    [$html] = $render([], 'https://theme.test/s/a/page/about', [], ['dreSearchAssets' => $boom, 'dreSearchBar' => $boom]);
    dre_check($failures, $checks, 'a throwing DRE Search falls back to core search in both header slots',
        substr_count($html, 'data-core-search') === 2 && str_starts_with(ltrim($html), '<!DOCTYPE html>'));
} catch (Throwable $e) {
    dre_check($failures, $checks, 'the layout renders without errors or warnings', false,
        get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
}

dre_report('Layout', $failures, $checks);
