<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../helper/BrowseLayout.php';
require_once __DIR__ . '/../helper/DreSearchUrl.php';
require_once __DIR__ . '/../helper/IsHomePage.php';

use OmekaTheme\Helper\BrowseLayout;
use OmekaTheme\Helper\DreSearchUrl;
use OmekaTheme\Helper\IsHomePage;

$failures = [];
$checks = 0;

$params = new class {
    public $view = 'list';
    public function fromQuery(string $key, string $default = '')
    {
        return $key === 'view' ? $this->view : $default;
    }
};
$pluginManager = new class($params) {
    public function __construct(private object $params) {}
    public function has(string $name): bool { return $name === 'params'; }
};
$browseView = new class($params, $pluginManager) {
    public function __construct(private object $params, private object $plugins) {}
    public function themeSetting(string $name) { return ['browse_layout' => 'togglegrid', 'truncate_body_property' => 'ellipsis'][$name] ?? null; }
    public function siteSetting(string $name) { return $name === 'browse_body_property_term' ? 'dcterms:abstract' : null; }
    public function getHelperPluginManager(): object { return $this->plugins; }
    public function params(): object { return $this->params; }
};
$browse = new BrowseLayout();
$browse->setView($browseView);
$layout = $browse();
dre_check($failures, $checks, 'valid visitor browse override wins', !$layout['isGrid'] && $layout['hasToggle']);
dre_check($failures, $checks, 'browse metadata settings are returned once',
    $layout['bodyTerm'] === 'dcterms:abstract' && $layout['truncate'] === 'ellipsis');

$site = new class {
    public function url(): string { return 'https://example.test/s/archive/'; }
    public function homepage(): object { return new class { public function slug(): string { return 'home'; } }; }
};
$homeView = new class($site) {
    public string $url = 'https://example.test/s/archive/page/home';
    public function __construct(private object $site) {}
    public function currentSite(): object { return $this->site; }
    public function serverUrl(bool $current = false): string { return $this->url; }
};
$home = new IsHomePage();
$home->setView($homeView);
dre_check($failures, $checks, 'configured home-page slug is recognized', $home() === true);
$notHome = new IsHomePage();
$homeView->url = 'https://example.test/s/archive/item/1';
$notHome->setView($homeView);
dre_check($failures, $checks, 'an item route is not the home page', $notHome() === false);

// Without a chosen home page, Omeka sends the site root to the menu's first page.
$menuSite = new class {
    public function url(): string { return 'https://example.test/s/archive-fr'; }
    public function homepage(): ?object { return null; }
    public function linkedPages(): array {
        $page = fn(string $slug) => new class($slug) {
            public function __construct(private string $slug) {}
            public function slug(): string { return $this->slug; }
        };
        return [12 => $page('home'), 13 => $page('about')];
    }
};
$menuView = new class($menuSite) {
    public string $url = '';
    public function __construct(private object $site) {}
    public function currentSite(): object { return $this->site; }
    public function serverUrl(bool $current = false): string { return $this->url; }
};
foreach (['/page/home' => true, '/page/about' => false, '/item/1' => false] as $path => $expected) {
    $menuView->url = 'https://example.test/s/archive-fr' . $path;
    $menuHome = new IsHomePage();
    $menuHome->setView($menuView);
    dre_check($failures, $checks, 'with no home page chosen, ' . $path . ($expected ? ' is' : ' is not') . ' home', $menuHome() === $expected);
}

// A site that DRE Site URLs serves at the root of its own host: its URL's path
// is '/', which the detection must not mistake for "unknown".
$rootSite = new class {
    public function url(): string { return 'https://wm2w.example/'; }
    public function homepage(): object { return new class { public function slug(): string { return 'home'; } }; }
};
$rootView = new class($rootSite) {
    public string $url = '';
    public function __construct(private object $site) {}
    public function currentSite(): object { return $this->site; }
    public function serverUrl(bool $current = false): string { return $this->url; }
};
foreach (['https://wm2w.example/' => true, 'https://wm2w.example' => true, 'https://wm2w.example/?lang=fr' => true,
    'https://wm2w.example/page/home' => true, 'https://wm2w.example/item/1' => false, 'https://wm2w.example/page/about' => false] as $url => $expected) {
    $rootView->url = $url;
    $rootHome = new IsHomePage();
    $rootHome->setView($rootView);
    dre_check($failures, $checks, 'a site at the root of its host: ' . $url . ($expected ? ' is' : ' is not') . ' home', $rootHome() === $expected);
}

$search = new DreSearchUrl();
$searchView = new class($site) {
    public bool $module = true;
    public function __construct(private object $site) {}
    public function currentSite(): object { return $this->site; }
    public function getHelperPluginManager(): object { return $this; }
    public function has(string $name): bool { return $this->module; }
};
$search->setView($searchView);
dre_check($failures, $checks, 'DRE Search URL is derived from the current site',
    $search() === 'https://example.test/s/archive/dre-search');

dre_check($failures, $checks, 'a query is carried in the module parameter',
    $search('orixá & co') === 'https://example.test/s/archive/dre-search?q=orix%C3%A1%20%26%20co' && $search->queryParam() === 'q');
$searchView->module = false;
dre_check($failures, $checks, 'module absence falls back to nonredirecting core search', $search() === 'https://example.test/s/archive/index/search');
dre_check($failures, $checks, 'core fallback uses the core full-text parameter',
    $search('x') === 'https://example.test/s/archive/index/search?fulltext_search=x' && $search->queryParam() === 'fulltext_search');
$params->view = ['grid'];
dre_check($failures, $checks, 'array browse input falls back without warnings', $browse()['isGrid']);

dre_report('Helpers', $failures, $checks);
