<?php
// Templates no other suite rendered: the footer and its partials, the
// contact bar, the page-title and item-with-metadata blocks, item and
// item-set browse, and the media page. They were only read as text, if at all,
// so a typo in one was a 500 on its page that no test saw. Core helpers are
// stubbed; the theme's own partials and helpers run for real where they can.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/support/ThemeView.php';
$failures = []; $checks = 0;

$chain = new class {
    public function __call(string $name, array $args) { return $this; }
    public function __toString(): string { return ''; }
};

function dre_doc(string $html): DOMXPath
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
    return new DOMXPath($doc);
}

/** A view with the core helpers every page template here reaches for. */
function dre_page_view(object $chain): ThemeTestView
{
    $view = new ThemeTestView();
    foreach (['headLink', 'htmlElement', 'searchFilters', 'browse'] as $helper) {
        $view->callbacks[$helper] = fn() => $chain;
    }
    $view->callbacks['assetUrl'] = fn($file) => '/' . $file;
    $view->callbacks['pageTitle'] = fn($title, $level = 2) => "<h{$level}>" . htmlspecialchars((string) $title) . "</h{$level}>";
    $view->callbacks['hyperlink'] = fn($text, $url, array $attrs = []) => '<a href="' . htmlspecialchars($url) . '" class="' . htmlspecialchars($attrs['class'] ?? '') . '">' . htmlspecialchars($text) . '</a>';
    $view->callbacks['DreSearchUrl'] = fn() => '/s/a/dre-search';
    $view->callbacks['url'] = fn() => '/s/a/item';
    $view->callbacks['ResourceTags'] = fn() => '';
    $view->callbacks['thumbnail'] = fn() => '';
    // Which pager a template asks for, in order.
    $view->callbacks['pagination'] = fn($partial = null) => '<!--pager:' . ($partial ?? 'common/pagination') . '-->';
    $view->callbacks['BrowseLayout'] = fn() => ['isGrid' => true, 'hasToggle' => true, 'truncate' => '', 'bodyTerm' => null];
    $view->helpers['BrowseSort'] = new class {
        public function __invoke(): self { return $this; }
        public function selector(string $resource): string { return '<form class="sorting"></form>'; }
    };
    $view->callbacks['partial:common/breadcrumb'] = fn() => '<nav class="breadcrumb"></nav>';
    $view->callbacks['partial:common/record-linked-data'] = fn($vars) => '<!--linked-data:' . $vars['resource']->id() . '-->';
    return $view;
}

function dre_pagers(string $html): array
{
    preg_match_all('/<!--pager:([^>]+)-->/', $html, $m);
    return $m[1];
}

class RenderTestBlocks
{
    public function __construct(private string $html = '') {}
    public function hasBlocks(): bool { return $this->html !== ''; }
    public function getBlocks(): string { return $this->html; }
}

// --- Footer -----------------------------------------------------------------
$view = new ThemeTestView();
$view->callbacks['assetUrl'] = fn($file) => '/' . $file;
$site = new class { public function title() { return 'AMIRA <beta>'; } };
$x = dre_doc($view->render('common/footer', ['site' => $site]));
dre_check($failures, $checks, 'the footer is one contentinfo landmark', $x->query('//footer[contains(@class,"main-footer")]')->length === 1);
dre_check($failures, $checks, 'the footer names the site, escaped', $x->query('//p[@class="main-footer__brand"]')->item(0)?->textContent === 'AMIRA <beta>');
dre_check($failures, $checks, 'the Cluster accounts show by default, each named',
    $x->query('//ul[@class="main-footer__social"]/li/a[@aria-label]')->length === 3);
dre_check($failures, $checks, 'the institution marks carry their names as alt text and intrinsic sizes',
    $x->query('//img[@alt="University of Bayreuth"][@width][@height]')->length === 1);
dre_check($failures, $checks, 'without contact settings there is no contact band, without legal links no legal list',
    $x->query('//*[contains(@class,"footer-contact-info")]')->length === 0 && $x->query('//ul[@class="main-footer__links"]')->length === 0);
dre_check($failures, $checks, 'no AMIRA description or links on an unrelated site',
    $x->query('//nav | //*[@class="main-footer__tagline"]')->length === 0);
$translatedSite = new class {
    public function title() { return 'Atlas'; }
    public function slug() { return 'atlas-fr'; }
    public function url() { return '/atlas-fr/'; }
};
$view->globalSettings['internationalisation_site_groups'] = ['atlas-fr' => ['amira', 'atlas-fr']];
$view->translations = ['Explore' => 'Explorer', 'Projects' => 'Projets'];
$x = dre_doc($view->render('common/footer', ['site' => $translatedSite]));
dre_check($failures, $checks, 'AMIRA translations use their own routed base, translated heading and link labels',
    $x->query('//nav/h2[text()="Explorer"]')->length === 1 && $x->query('//nav//a')->length === 4
    && $x->query('//nav//a[@href="/atlas-fr/page/research-projects"][text()="Projets"]')->length === 1);
$view->translations = [];
$view->themeSettings = ['footer_show_links' => '0'];
dre_check($failures, $checks, 'the AMIRA defaults can be disabled',
    dre_doc($view->render('common/footer', ['site' => $translatedSite]))->query('//nav')->length === 0);
$view->themeSettings = [
    'footer_title' => 'Archive <beta>', 'footer_links_heading' => 'Read & reuse',
    'footer_links' => "About <us> | about\r\nPartner | https://example.test/\nBad | javascript:alert(1)\nNo link\n | page",
    'footer_show_institutions' => '0', 'footer_show_atlas' => '0',
    'footer_partner_logo' => 42, 'footer_partner_name' => 'Partner <A>', 'footer_partner_url' => 'javascript:alert(1)',
];
$view->callbacks['themeSettingAssetUrl'] = fn($key) => $key === 'footer_partner_logo' ? '/partner.png' : null;
$x = dre_doc($view->render('common/footer', ['site' => $translatedSite]));
dre_check($failures, $checks, 'custom links replace the defaults, escape labels and skip malformed and unsafe entries',
    $x->query('//p[@class="main-footer__brand"]')->item(0)?->textContent === 'Archive <beta>'
    && $x->query('//nav/h2')->item(0)?->textContent === 'Read & reuse' && $x->query('//nav//a')->length === 2
    && $x->query('//nav//a[@href="/atlas-fr/page/about"]')->item(0)?->textContent === 'About <us>'
    && $x->query('//nav//a[@href="https://example.test/"]')->length === 1);
dre_check($failures, $checks, 'the partner mark works alone, without a globe or unsafe link',
    $x->query('//li/img[@src="/partner.png"]')->item(0)?->getAttribute('alt') === 'Partner <A>'
    && $x->query('//img')->length === 1 && $x->query('//*[@class="main-footer__atlas"]')->length === 0);
$view->callbacks['themeSettingAssetUrl'] = fn() => null;
dre_check($failures, $checks, 'a deleted partner logo leaves no empty panel',
    dre_doc($view->render('common/footer', ['site' => $translatedSite]))->query('//*[@class="main-footer__institutions"]')->length === 0);
$view->themeSettings = ['social_cluster_accounts' => '0', 'footer_show_institutions' => '0'];
$x = dre_doc($view->render('common/footer', ['site' => $site]));
dre_check($failures, $checks, 'with the Cluster accounts turned off and no URL set, there is no social list',
    $x->query('//ul[@class="main-footer__social"]')->length === 0);
dre_check($failures, $checks, 'with institutional marks turned off, the footer omits them',
    $x->query('//div[@class="main-footer__institutions"]')->length === 0);
unset($view->themeSettings['footer_show_institutions']);
$view->themeSettings['facebook_url'] = 'https://facebook.example/icdl';
$x = dre_doc($view->render('common/footer', ['site' => $site]));
dre_check($failures, $checks, 'with the Cluster accounts off, a URL the site sets still shows, alone',
    $x->query('//ul[@class="main-footer__social"]/li/a')->length === 1
    && $x->query('//a[@href="https://facebook.example/icdl"]')->length === 1);
$view->themeSettings = [
    'contact_info_position' => ['footer'], 'contact_info_email' => 'dre@example.test', 'contact_info_phone' => '+49 <1>',
    'footer_bottom_privacy_link' => 'https://example.test/privacy', 'twitter_url' => 'https://x.example/dre',
];
$x = dre_doc($view->render('common/footer', ['site' => $site]));
dre_check($failures, $checks, 'contact details in the footer are escaped links',
    $x->query('//a[@href="mailto:dre@example.test"]')->length === 1 && $x->query('//a[@href="tel:+49 <1>"]')->item(0)?->textContent === '+49 <1>');
dre_check($failures, $checks, 'a privacy link without a title shows its URL',
    $x->query('//ul[@class="main-footer__links"]/li/a')->item(0)?->textContent === 'https://example.test/privacy');
dre_check($failures, $checks, 'a configured network joins the defaults with its label', $x->query('//a[@aria-label="X (Twitter)"]')->length === 1);
dre_check($failures, $checks, 'a location without a link is plain text',
    $x->query('//p[contains(@class,"contact_info_location")]')->length === 0);
$view->themeSettings += ['contact_info_location' => 'Bayreuth <campus>', 'contact_info_location_link' => 'https://maps.example/?q=a&b'];
$x = dre_doc($view->render('common/footer', ['site' => $site]));
dre_check($failures, $checks, 'the footer links the location when "Location Link" is set, as the top bar does',
    $x->query('//p[contains(@class,"contact_info_location")]/a[@href="https://maps.example/?q=a&b"][@rel="noopener noreferrer"]')->item(0)?->textContent === 'Bayreuth <campus>');
unset($view->themeSettings['contact_info_location_link']);
$x = dre_doc($view->render('common/footer', ['site' => $site]));
dre_check($failures, $checks, 'without the link setting the location stays plain text',
    $x->query('//p[contains(@class,"contact_info_location")]')->item(0)?->textContent === 'Bayreuth <campus>' && $x->query('//p[contains(@class,"contact_info_location")]/a')->length === 0);
$view->themeSettings = [
    'contact_info_position' => ['footer', 'top_header'],
    'contact_info_location' => 'Bayreuth',
    'contact_info_location_link' => 'javascript:alert(1)',
    'social_cluster_accounts' => '0',
    'facebook_url' => 'javascript:alert(1)',
    'twitter_url' => 'data:text/html,<svg>',
    'footer_bottom_terms_link' => 'javascript:alert(1)',
    'footer_bottom_privacy_link' => 'vbscript:msgbox(1)',
];
$x = dre_doc($view->render('common/footer', ['site' => $site]));
dre_check($failures, $checks, 'footer drops javascript:, data: and vbscript: URLs from location, social and legal settings',
    $x->query('//p[contains(@class,"contact_info_location")]/a')->length === 0
    && $x->query('//ul[@class="main-footer__social"]')->length === 0
    && $x->query('//ul[@class="main-footer__links"]')->length === 0);
$xTop = dre_doc($view->render('common/top-header'));
dre_check($failures, $checks, 'top bar renders a non-http location link as plain text, never an executable href',
    $xTop->query('//a[contains(@class,"contact_info_location")]')->length === 0
    && trim((string) $xTop->query('//div[contains(@class,"contact_info_location")]')->item(0)?->textContent) === 'Bayreuth');
$view->themeSettings = [
    'banner_heading' => 'AMIRA',
    'banner_button_link' => 'javascript:alert(1)',
    'banner_button_label' => 'Bad',
    'banner_button2_link' => '/amira/page/about',
    'banner_button2_label' => 'About',
];
$view->callbacks['CollectionStats'] = fn() => [];
$view->helpers['DreSearchUrl'] = new class {
    public function __invoke(): string { return '/s/a/dre-search'; }
    public function queryParam(): string { return 'q'; }
};
$bannerData = $view->helper('SiteChrome')->banner(null, true);
dre_check($failures, $checks, 'SiteChrome drops unsafe banner link schemes while keeping site-relative paths',
    $bannerData !== null && $bannerData['heroLinks'] === [['href' => '/amira/page/about', 'label' => 'About']]);
$view->themeSettings = [];
// The footer renders on every page: a translation asking for a second argument
// must fall back to the msgid, not throw ArgumentCountError site-wide.
$view->translations = ['Designed & developed by %s' => 'Conçu par %1$s et %2$s'];
try {
    $x = dre_doc($view->render('common/footer', ['site' => $site]));
    $credit = $x->query('//p[@class="main-footer__credit"]')->item(0);
    $faultyFormatSurvives = trim((string) $credit?->textContent) === 'Designed & developed by Frédérick Madore'
        && $x->query('//p[@class="main-footer__credit"]/a[@href="https://www.frederickmadore.com/"]')->length === 1;
} catch (\Throwable $e) {
    $faultyFormatSurvives = false;
}
dre_check($failures, $checks, 'a faulty footer-credit translation falls back to the English credit', $faultyFormatSurvives);
$view->translations = [];

// --- Resource tags ------------------------------------------------------------
$view = new ThemeTestView();
$tagged = new class('Tagged', 5) extends ThemeTestResource {
    public function resourceClass() { return new class { public function id() { return 23; } }; }
    public function displayResourceClassLabel() { return 'Person <1>'; }
};
dre_check($failures, $checks, 'no tags without the setting, or without a resource',
    $view->ResourceTags($tagged) === '' && $view->ResourceTags(null) === '');
$view->themeSettings['resource_tags'] = ['resource_type', 'resource_class'];
$html = $view->ResourceTags($tagged);
$x = dre_doc($html);
dre_check($failures, $checks, 'the type and class tags carry their labels, escaped',
    array_map(fn($tag) => $tag->textContent, iterator_to_array($x->query('//div[@class="resource-tag"]'))) === ['Item', 'Person <1>']);
preg_match_all('/--tag-hue: (\d+)deg;/', $html, $hues);
dre_check($failures, $checks, 'each tag has a hue of its own, within the circle, the same every time',
    count(array_unique($hues[1])) === 2 && max($hues[1]) < 360 && $view->ResourceTags($tagged) === $html);
$view->themeSettings['resource_tags'] = ['resource_class'];
dre_check($failures, $checks, 'a record without a class gets no empty tag row', $view->ResourceTags(new ThemeTestResource()) === '');

// --- Collecting form block ------------------------------------------------------
$view = new ThemeTestView();
$view->callbacks['form'] = fn($form) => '<form name="' . $form . '"></form>';
$x = dre_doc($view->render('common/block-layout/collecting-block-one', ['cForm' => new class {
    public function label() { return 'Share a <photo>'; }
    public function getForm() { return 'collecting'; }
}]));
dre_check($failures, $checks, 'a Collecting form sits under its escaped name',
    $x->query('//div[@class="collecting-block-form"]/h2')->item(0)?->textContent === 'Share a <photo>' && $x->query('//form[@name="collecting"]')->length === 1);

// --- The contact bar above the header ----------------------------------------
$view = new ThemeTestView();
$view->themeSettings = ['contact_info_position' => ['top_header'], 'contact_info_location_link' => 'https://maps.example/', 'contact_info_phone' => ' '];
dre_check($failures, $checks, 'the contact bar without a detail to show does not render', trim($view->render('common/top-header')) === '');
$view->themeSettings['contact_info_email'] = 'dre@example.test';
$x = dre_doc($view->render('common/top-header'));
dre_check($failures, $checks, 'with one detail it shows that one',
    $x->query('//*[contains(@class,"contact_info ")]')->length === 1 && $x->query('//a[@href="mailto:dre@example.test"]')->length === 1);
$view->themeSettings['contact_info_position'] = ['footer'];
dre_check($failures, $checks, 'placed in the footer, it leaves the header alone', trim($view->render('common/top-header')) === '');

// --- Page-title block ---------------------------------------------------------
$view = new ThemeTestView();
$view->callbacks['IsHomePage'] = fn() => false;
dre_check($failures, $checks, 'the page-title block is the page h1, escaped',
    trim($view->render('common/block-layout/page-title', ['pageTitle' => 'About <us>'])) === '<h1 class="title">About &lt;us&gt;</h1>');
$view->callbacks['IsHomePage'] = fn() => true;
$view->callbacks['currentSite'] = fn() => $site;
dre_check($failures, $checks, 'on the home page the masthead owns the h1 and the block stands down',
    trim($view->render('common/block-layout/page-title', ['pageTitle' => 'Home'])) === '');

// --- Item-with-metadata block ---------------------------------------------------
class RenderTestItem extends ThemeTestResource
{
    public $titleValue = null;
    /** @var array<string, object> language → title value, for a locale-filtered site */
    public array $titlesByLang = [];
    public function resourceTemplate() { return null; }
    public function value(string $term, array $options = [])
    {
        if ($term !== 'dcterms:title') return null;
        foreach ((array) ($options['lang'] ?? []) as $lang) if (isset($this->titlesByLang[$lang])) return $this->titlesByLang[$lang];
        return isset($options['lang']) ? null : $this->titleValue;
    }
    public function displayTitle($default = null, $lang = null): string
    {
        $value = $lang !== null ? $this->value('dcterms:title', ['lang' => $lang]) : null;
        return $value ? (string) $value : $this->title;
    }
    public function displayValues(array $options = []): string { return '<dl class="values" data-chrome="' . var_export($options['recordChrome'] ?? true, true) . '"></dl>'; }
    public function itemSets(): array { return []; }
    public function media(): array { return []; }
}
$view = new ThemeTestView();
$view->callbacks['ResourceTags'] = fn() => '';
$item = new RenderTestItem('<Untitled & co>', 3);
$attachment = new class($item) {
    public function __construct(public $record) {}
    public function item() { return $this->record; }
};
$x = dre_doc($view->render('common/block-layout/item-with-metadata', ['attachments' => [$attachment]]));
$heading = $x->query('//h2[@class="item-with-metadata__heading"]')->item(0);
dre_check($failures, $checks, 'an attached item without a title value renders its escaped title and no language',
    $heading && trim($heading->textContent) === '<Untitled & co>' && $x->query('//span[@class="language"]')->length === 0);
dre_check($failures, $checks, 'the attached item title is an h2 (no level skipped under the page h1) linking to the item',
    $x->query('//h3')->length === 0 && $x->query('//h2[@class="item-with-metadata__heading"]/a[@href="/s/a/item/3"]')->length === 1);
dre_check($failures, $checks, 'the attached item\'s values render without the record page chrome', $x->query('//dl[@data-chrome="false"]')->length === 1);
$item->titleValue = new class { public function lang() { return 'fr"><b>'; } };
$x = dre_doc($view->render('common/block-layout/item-with-metadata', ['attachments' => [$attachment]]));
dre_check($failures, $checks, 'the title language is shown, escaped', $x->query('//span[@class="language"]')->item(0)?->textContent === 'fr"><b>' && $x->query('//b')->length === 0);
dre_check($failures, $checks, 'the title link carries the title language as lang=, escaped',
    $x->query('//h2/a')->item(0)?->getAttribute('lang') === 'fr"><b>');
$view->settings['show_locale_label'] = false;
$x = dre_doc($view->render('common/block-layout/item-with-metadata', ['attachments' => [$attachment]]));
dre_check($failures, $checks, 'without locale labels the language is not shown but still declared',
    $x->query('//span[@class="language"]')->length === 0 && $x->query('//h2/a[@lang]')->length === 1);
// A site that filters values by locale shows the title in the page language (fr).
$view->settings = ['filter_locale_values' => true];
$item->titleValue = new class { public function lang() { return 'en'; } public function __toString(): string { return 'English title'; } };
$item->titlesByLang = ['fr' => new class { public function lang() { return 'fr'; } public function __toString(): string { return 'Titre français'; } }];
$x = dre_doc($view->render('common/block-layout/item-with-metadata', ['attachments' => [$attachment]]));
dre_check($failures, $checks, 'on a locale-filtered site the title and its lang= follow the page language',
    trim((string) $x->query('//h2/a')->item(0)?->textContent) === 'Titre français' && $x->query('//h2/a')->item(0)?->getAttribute('lang') === 'fr');
$view->settings = [];

// --- Site-page browse ----------------------------------------------------------
$view = dre_page_view($chain);
$view->callbacks['searchFilters'] = fn() => '<div class="search-filters">filters</div>';
$view->callbacks['url'] = fn($route, $params = [], $options = [], $reuse = false) => $route === 'site/page-browse' ? '/s/a/page' : '/s/a/item';
$page = new class { public function title() { return 'About <us>'; } public function link($text) { return '<a href="/s/a/page/about">' . htmlspecialchars($text) . '</a>'; } };
$x = dre_doc($view->render('omeka/site/page/browse', ['pages' => [$page]]));
dre_check($failures, $checks, 'site-page browse lists the pages under one h1 and shows the active filters',
    $x->query('//h1')->length === 1 && $x->query('//ul[@class="pages-list"]/li/a')->item(0)?->textContent === 'About <us>'
    && $x->query('//div[@class="search-filters"]')->length === 1);
$view->query = ['fulltext_search' => 'nothing here'];
$x = dre_doc($view->render('omeka/site/page/browse', ['pages' => []]));
dre_check($failures, $checks, 'a fruitless page search shows the shared empty state, leading back to all pages',
    str_contains($x->query('//p[@class="search-empty__lead"]')->item(0)?->textContent ?? '', 'No pages match this search')
    && $x->query('//div[@class="search-empty__actions"]/a[@href="/s/a/page"]')->item(0)?->textContent === 'Browse all pages');
$view->query = [];
$x = dre_doc($view->render('omeka/site/page/browse', ['pages' => []]));
dre_check($failures, $checks, 'a site without pages keeps the plain notice',
    $x->query('//div[@class="search-empty"]')->length === 0 && str_contains($x->document->textContent, 'No pages found'));

// --- Browse-preview block ----------------------------------------------------
class RenderTestPreviewView extends ThemeTestView
{
    public $heading = 'Recent <items>';
    public $resourceType = 'item';
    public $components = ['resource-heading'];
    public $resources = [];
    public $linkText = '';
}
$view = new RenderTestPreviewView();
$view->callbacks['BrowseLayout'] = fn() => ['isGrid' => true, 'truncate' => '', 'hasToggle' => false];
$view->callbacks['url'] = fn() => '/s/a/item';
$view->callbacks['hyperlink'] = fn($text, $url, $attrs = []) => '<a href="' . $url . '">' . htmlspecialchars($text) . '</a>';
$x = dre_doc($view->render('common/block-layout/browse-preview'));
dre_check($failures, $checks, 'the browse-preview heading is an h2, as in core, linking to its list',
    $x->query('//h3')->length === 0 && trim((string) $x->query('//div[@class="preview-header"]/h2/a[@href="/s/a/item"]')->item(0)?->textContent) === 'Recent <items>');

// --- Item-set browse ---------------------------------------------------------------
class RenderTestSet extends ThemeTestResource
{
    public function resourceName(): string { return 'item_sets'; }
}
$view = dre_page_view($chain);
$html = $view->render('omeka/site/item-set/browse', ['itemSets' => [new RenderTestSet('Set one', 11), new RenderTestSet('Set <two>', 12)]]);
$x = dre_doc($html);
dre_check($failures, $checks, 'item-set browse has one level-one title', $x->query('//h1')->length === 1 && trim($x->query('//h1')->item(0)->textContent) === 'Item sets');
dre_check($failures, $checks, 'item-set browse renders a card per set, typed by the resource', $x->query('//div[contains(@class,"item-set") and contains(@class,"resource")]')->length === 2);
dre_check($failures, $checks, 'item-set browse asks for the top pager, then the bottom one', dre_pagers($html) === ['common/pagination-top', 'common/pagination-bottom']);

// --- Item browse -------------------------------------------------------------------
$view = dre_page_view($chain);
$html = $view->render('omeka/site/item/browse', ['items' => [new ThemeTestResource('First', 21), new ThemeTestResource('Second', 22)]]);
$x = dre_doc($html);
dre_check($failures, $checks, 'item browse has one level-one title', $x->query('//h1')->length === 1 && trim($x->query('//h1')->item(0)->textContent) === 'Items');
dre_check($failures, $checks, 'item browse renders a card per item, the first ones staggered',
    $x->query('//div[contains(@class,"item") and contains(@class,"resource")][@data-rv-reveal]')->length === 2);
dre_check($failures, $checks, 'item browse asks for the top pager, then the bottom one', dre_pagers($html) === ['common/pagination-top', 'common/pagination-bottom']);
dre_check($failures, $checks, 'item browse uses the curated sort selector', $x->query('//form[@class="sorting"]')->length === 1);

$view->query = ['fulltext_search' => ' orixá '];
$x = dre_doc($view->render('omeka/site/item/browse', ['items' => []]));
dre_check($failures, $checks, 'a fruitless search gets the empty state with hints and two ways on',
    $x->query('//div[@class="search-empty"]//ul[@class="search-empty__hints"]/li')->length === 3
    && $x->query('//div[@class="search-empty__actions"]/a')->length === 2);
$view->query = [];
$x = dre_doc($view->render('omeka/site/item/browse', ['items' => []]));
dre_check($failures, $checks, 'empty filters say so, without search hints',
    str_contains($x->query('//p[@class="search-empty__lead"]')->item(0)?->textContent ?? '', 'No items match') && $x->query('//ul[@class="search-empty__hints"]')->length === 0);

// An item set's own page is item browse with the set: its title, the project
// notice and a search scoped to the project's records.
$project = new ThemeTestResource('A <project>', 1797);
$view = dre_page_view($chain);
$view->callbacks['resourcePageBlocks'] = fn($r, $region = 'main') => new RenderTestBlocks($region === 'main' ? '<p class="block-main"></p>' : '');
$view->helpers['ProjectCollections'] = new class($project) {
    public function __construct(private $project) {}
    public function __invoke(): self { return $this; }
    public function projectOf($set) { return $this->project; }
    public function recordsUrl($p): string { return '/s/a/dre-search?f.project_id_s=1797'; }
};
$html = $view->render('omeka/site/item/browse', ['items' => [new ThemeTestResource('First', 21)], 'itemSet' => new RenderTestSet('The set', 30)]);
$x = dre_doc($html);
dre_check($failures, $checks, 'a set page is titled by the set, with Items as its h2',
    trim($x->query('//h1')->item(0)?->textContent ?? '') === 'The set' && trim($x->query('//div[@class="item-set-items"]/h2')->item(0)?->textContent ?? '') === 'Items');
dre_check($failures, $checks, 'a project\'s set says whose records these are, escaped, as a note',
    $x->query('//div[@class="record-notice"][@role="note"]//a[@href="/s/a/item/1797"]')->item(0)?->textContent === 'A <project>');
dre_check($failures, $checks, 'a project\'s set searches the project\'s records',
    $x->query('//a[@class="collection-search"][@href="/s/a/dre-search?f.project_id_s=1797"]')->length === 1);
dre_check($failures, $checks, 'the set\'s blocks render in the main region, with its linked-data block',
    $x->query('//div[@class="main-region"]//p[@class="block-main"]')->length === 1 && str_contains($html, '<!--linked-data:30-->'));

// --- Hierarchy page --------------------------------------------------------------
$view = dre_page_view($chain);
$view->callbacks['HierarchyTree'] = fn() => ['nodes' => [], 'itemSets' => []];
$grouping = new class {
    public function getLabel() { return 'Grouping <one>'; }
    public function getItemSet() { return null; }
    public function getHierarchy() { return $this; }
};
$html = $view->render('hierarchy/site/index/hierarchy', ['hierarchyGrouping' => $grouping, 'itemSet' => null, 'items' => [new ThemeTestResource('First', 21)]]);
$x = dre_doc($html);
dre_check($failures, $checks, 'a hierarchy page is titled by its grouping, escaped', $x->query('//h1')->item(0)?->textContent === 'Grouping <one>');
dre_check($failures, $checks, 'a hierarchy page lists its items and asks for the top pager, then the bottom one',
    $x->query('//ul[@class="resource-list"]/li')->length === 1 && dre_pagers($html) === ['common/pagination-top', 'common/pagination-bottom']);
dre_check($failures, $checks, 'a hierarchy page offers the curated sorts, as item browse does',
    $x->query('//div[@class="browse-controls"]/form[@class="sorting"]')->length === 1);
$x = dre_doc($view->render('hierarchy/site/index/hierarchy', ['hierarchyGrouping' => $grouping, 'itemSet' => null, 'items' => []]));
dre_check($failures, $checks, 'an empty grouping shows the empty state, not an empty list',
    $x->query('//ul[@class="resource-list"]')->length === 0
    && str_contains($x->query('//p[@class="search-empty__lead"]')->item(0)?->textContent ?? '', 'No items in this grouping match'));

// --- Media page --------------------------------------------------------------------
class RenderTestMedia extends ThemeTestResource
{
    public function __construct(string $title, int $id, private $parent) { parent::__construct($title, $id); }
    public function resourceName(): string { return 'media'; }
    public function item() { return $this->parent; }
}
$view = dre_page_view($chain);
$view->callbacks['resourcePageBlocks'] = fn($r, $region = 'main') => new RenderTestBlocks($region === 'main' ? '<p class="block-main"></p>' : '');
$media = new RenderTestMedia('Scan <1>', 40, new ThemeTestResource('Parent & item', 41));
$html = $view->render('omeka/site/media/show', ['media' => $media]);
$x = dre_doc($html);
dre_check($failures, $checks, 'the media page has one escaped level-one title', $x->query('//h1')->length === 1 && $x->query('//h1')->item(0)->textContent === 'Scan <1>');
dre_check($failures, $checks, 'the media page links to its item', $x->query('//p[contains(@class,"media-parent-item")]/a[@href="/s/a/item/41"]')->length === 1);
dre_check($failures, $checks, 'the media page renders its blocks and its linked-data block',
    $x->query('//div[@class="main-region"]//p[@class="block-main"]')->length === 1 && str_contains($html, '<!--linked-data:40-->'));

// --- Resource values: global property_label_information fallback --------------
$rvView = new ThemeTestView();
$rvProp = new class {
    public function label() { return 'Title'; }
    public function term() { return 'dcterms:title'; }
    public function vocabulary() { return new class { public function label() { return 'Dublin Core'; } }; }
};
$rvVal = new class {
    public function type() { return 'literal'; }
    public function lang() { return ''; }
    public function valueAnnotation() { return null; }
    public function valueResource() { return null; }
    public function isPublic() { return true; }
    public function asHtml($lang = null) { return 'Sample'; }
};
$rvValues = ['dcterms:title' => ['property' => $rvProp, 'alternate_label' => null, 'values' => [$rvVal]]];
$rvView->globalSettings['property_label_information'] = 'term';
$rvHtml = $rvView->render('common/resource-values', ['values' => $rvValues]);
dre_check($failures, $checks, 'resource-values inherits global property_label_information when the site setting is empty',
    str_contains($rvHtml, '(dcterms:title)'));
$rvView->settings['property_label_information'] = 'none';
$rvHtml = $rvView->render('common/resource-values', ['values' => $rvValues]);
dre_check($failures, $checks, 'an explicit site setting of none overrides the global property_label_information',
    !str_contains($rvHtml, '(dcterms:title)'));

dre_report('TemplateRender', $failures, $checks);
