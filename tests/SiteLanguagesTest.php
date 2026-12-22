<?php
/**
 * The languages the switcher offers (helper/SiteLanguages.php) and how it
 * prints them (view/common/language-switcher.phtml).
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/support/ThemeView.php';

$failures = [];
$checks = 0;

$site = fn(string $slug) => new class($slug) {
    public function __construct(private string $slug) {}
    public function slug(): string { return $this->slug; }
};
/** A view on a site in a group; `$lists` replaces what languageList() answers. */
$view = function (array $lists = []): ThemeTestView {
    $lists += [
        'site_groups' => ['amira' => ['amira', 'amira-fr'], 'amira-fr' => ['amira', 'amira-fr']],
        'locale_sites' => ['amira' => 'en_US', 'amira-fr' => 'fr', 'icdl' => 'en_US'],
        'current_page' => [
            ['site' => 'amira', 'url' => '/s/amira/item/7?x=1&y=2'],
            ['site' => 'amira-fr', 'url' => '/s/amira-fr/item/7?x=1&y=2'],
        ],
    ];
    $view = new ThemeTestView();
    $view->callbacks['languageList'] = function (string $type) use ($lists) {
        if ($lists[$type] instanceof Throwable) throw $lists[$type];
        return $lists[$type];
    };
    $view->callbacks['url'] = fn($route, $params) => '/home/' . $params['site-slug'];
    return $view;
};

$languages = $view()->SiteLanguages($site('amira'));
dre_check($failures, $checks, 'the group\'s sites are listed with their own names, and no other site',
    array_column($languages, 'name') === ['English', 'Français']
    && array_column($languages, 'lang') === ['en-US', 'fr']
    && array_column($languages, 'code') === ['EN', 'FR'], var_export($languages, true));
dre_check($failures, $checks, 'the current site is marked by its slug, the other links to the same page',
    array_column($languages, 'current') === [true, false]
    && $languages[1]['url'] === '/s/amira-fr/item/7?x=1&y=2' && $languages[1]['counterpart'] === true);

$noTranslation = $view(['current_page' => [
    ['site' => 'amira', 'url' => '/s/amira/page/news'], ['site' => 'amira-fr', 'url' => '/s/amira/page/news'],
]])->SiteLanguages($site('amira'));
dre_check($failures, $checks, 'a page without a translation links to the other home page, not to itself',
    $noTranslation[1]['url'] === '/home/amira-fr' && $noTranslation[1]['counterpart'] === false);

foreach (['throws' => new Error('no route match'), 'lists nothing' => []] as $case => $answer) {
    $onError = $view(['current_page' => $answer])->SiteLanguages($site('amira'));
    dre_check($failures, $checks, "an error page still offers the other language when the module {$case}",
        ($onError[1]['url'] ?? '') === '/home/amira-fr');
}

$none = [
    'a site outside any group' => $view()->SiteLanguages($site('icdl')),
    'a translation the visitor may not see' => $view(['locale_sites' => ['amira' => 'en_US']])->SiteLanguages($site('amira')),
    'the module failing altogether' => $view(['site_groups' => new Error('down')])->SiteLanguages($site('amira')),
    'no Internationalisation module' => (new ThemeTestView())->SiteLanguages($site('amira')),
];
foreach ($none as $case => $result) {
    dre_check($failures, $checks, "nothing is offered with {$case}", $result === [], var_export($result, true));
}
dre_check($failures, $checks, 'and then nothing is printed',
    trim((new ThemeTestView())->render('common/language-switcher', ['site' => $site('amira')])) === '');

$html = $view()->render('common/language-switcher', ['site' => $site('amira')]);
$doc = new DOMDocument();
@$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
$x = new DOMXPath($doc);
dre_check($failures, $checks, 'the header variant is a closed disclosure named by its visible code',
    $x->query('//button[@aria-expanded="false"][@data-language-toggle]')->length === 1
    && preg_replace('/\s+/', ' ', trim($x->query('//button')->item(0)->textContent)) === 'Language EN');
dre_check($failures, $checks, 'the current language is text, the other a link with its language',
    $x->query('//span[@aria-current="true"][@lang="en-US"]')->length === 1
    && $x->query('//a[@hreflang="fr"][@lang="fr"][@data-language-keep]')->length === 1
    && $x->query('//a')->item(0)->getAttribute('href') === '/s/amira-fr/item/7?x=1&y=2', $html);
$list = $view()->render('common/language-switcher', ['site' => $site('amira'), 'variant' => 'list']);
dre_check($failures, $checks, 'the drawer variant has the links without the button',
    !str_contains($list, '<button') && str_contains($list, 'hreflang="fr"'));

dre_report('Site languages', $failures, $checks);
