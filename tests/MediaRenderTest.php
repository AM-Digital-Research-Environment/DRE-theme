<?php
/**
 * How a media is titled and rendered: helper/MediaRender.php and
 * ValueReader::title(), through the templates that print a media. Most of
 * AMIRA's media have no title of their own, and Media::displayTitle() then
 * answers with the source, a web address.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/support/ThemeView.php';
require_once dirname(__DIR__) . '/helper/ValueReader.php';

use OmekaTheme\Helper\ValueReader;

$failures = [];
$checks = 0;

/** A media whose renderer prints $html, or its thumbnail alt when that is null. */
class RenderTestMedia extends ThemeTestResource
{
    public ?object $owner = null;
    public string $alt = '';
    public ?string $html = null;
    public array $rendered = [];
    public function resourceName(): string { return 'media'; }
    public function ingester() { return 'youtube'; }
    public function item() { return $this->owner ?? throw new RuntimeException('no item'); }
    public function altText() { return $this->alt; }
    public function originalUrl() { return '/files/original/1.jpg'; }
    public function caption() { return ''; }
    public function render(array $options = [])
    {
        $this->rendered = $options;
        return $this->html ?? '<img alt="' . htmlspecialchars($options['thumbnailAttribs']['alt'] ?? '', ENT_QUOTES) . '">';
    }
}
class RenderTestItem extends ThemeTestResource
{
    /** @var list<RenderTestMedia> */
    public array $all = [];
    public function media() { return $this->all; }
    public function add(RenderTestMedia ...$media): self
    {
        foreach ($media as $one) { $one->owner = $this; $this->all[] = $one; }
        return $this;
    }
}

const VIDEO = 'https://www.youtube.com/watch?v=abc123';

// --- The title ---------------------------------------------------------------
$single = new RenderTestMedia(VIDEO, 501);
(new RenderTestItem('Interview with a griot', 901))->add($single);
dre_check($failures, $checks, 'an untitled media takes its item\'s title', ValueReader::title($single) === 'Interview with a griot');

$first = new RenderTestMedia('https://iiif.example.org/a/info.json', 502);
$second = new RenderTestMedia('www.example.org/b.jpg', 503);
$named = new RenderTestMedia('Verso', 504);
$album = (new RenderTestItem('Photo album', 902))->add($first, $second, $named);
dre_check($failures, $checks, 'one of several says which it is',
    ValueReader::title($first) === 'Photo album (1)' && ValueReader::title($second) === 'Photo album (2)');
dre_check($failures, $checks, 'a title in words is kept', ValueReader::title($named) === 'Verso');
$described = new RenderTestMedia(VIDEO, 505);
$described->alt = 'A griot sings';
$album->add($described);
dre_check($failures, $checks, 'its alt text comes before the item\'s title', ValueReader::title($described) === 'A griot sings');
dre_check($failures, $checks, 'a media whose item cannot be read keeps what core gives', ValueReader::title(new RenderTestMedia(VIDEO, 506)) === VIDEO);
dre_check($failures, $checks, 'an item keeps its title, whatever it is', ValueReader::title(new ThemeTestResource(VIDEO, 3)) === VIDEO);
foreach (['photo_123.jpg' => false, 'See https://example.org' => false, '//cdn.example.org/x' => true, 'WWW.example.org' => true, 'http://a.b/c d' => false] as $text => $expected) {
    dre_check($failures, $checks, 'an address or not: ' . $text, ValueReader::isAddress($text) === $expected);
}

// --- The rendered media --------------------------------------------------------
$view = new ThemeTestView();
$frame = fn(string $attributes) => '<div><iframe width="640"' . $attributes . ' allowfullscreen></iframe></div>';
$renderFrame = function (string $attributes) use ($view, $single, $frame): string {
    $single->html = $frame($attributes);
    return $view->MediaRender($single);
};
$expected = '<div><iframe title="Interview with a griot" width="640" allowfullscreen></iframe></div>';
dre_check($failures, $checks, 'a frame titled with an address is named', $renderFrame(' title="' . VIDEO . '&amp;t=1"') === $expected, $renderFrame(' title="' . VIDEO . '"'));
dre_check($failures, $checks, 'a frame without a title is named', $renderFrame('') === $expected);
dre_check($failures, $checks, 'a frame with an empty title is named', $renderFrame(" title=''") === $expected);
dre_check($failures, $checks, 'a frame titled in words keeps its title', $renderFrame(' title="A concert"') === $frame(' title="A concert"'));
dre_check($failures, $checks, 'a data-title is not the frame\'s title',
    $renderFrame(' data-title="x"') === '<div><iframe title="Interview with a griot" width="640" data-title="x" allowfullscreen></iframe></div>');
$single->owner->title = 'A "quoted" <title> & $1';
dre_check($failures, $checks, 'the name is escaped, and never a replacement pattern',
    str_contains($renderFrame(''), 'title="A &quot;quoted&quot; &lt;title&gt; &amp; $1"'), $renderFrame(''));
$single->owner->title = 'Interview with a griot';
$single->html = null;
$view->MediaRender($single, ['thumbnailType' => 'large', 'thumbnailAttribs' => ['class' => 'x']]);
dre_check($failures, $checks, 'a renderer gets the name as its thumbnail alt, beside the caller\'s options',
    $single->rendered === ['thumbnailAttribs' => ['alt' => 'Interview with a griot', 'class' => 'x'], 'thumbnailType' => 'large']
    || $single->rendered == ['thumbnailType' => 'large', 'thumbnailAttribs' => ['alt' => 'Interview with a griot', 'class' => 'x']]);

// --- The templates that print one ------------------------------------------------
$blocks = 'common/resource-page-block-layout/';
$single->html = $frame(' title="' . VIDEO . '"');
$html = $view->render($blocks . 'media-render', ['resource' => $single]);
dre_check($failures, $checks, 'the media page\'s player is named', str_contains($html, 'title="Interview with a griot"') && !str_contains($html, 'youtube.com'), $html);
$html = $view->render($blocks . 'media-embeds', ['resource' => $single->owner]);
dre_check($failures, $checks, 'an item\'s embeds are named, each in its own block',
    substr_count($html, 'class="media-embed"') === 1 && str_contains($html, 'title="Interview with a griot"') && !str_contains($html, 'youtube.com'), $html);
dre_check($failures, $checks, 'an item without media prints no embeds', trim($view->render($blocks . 'media-embeds', ['resource' => new RenderTestItem('Empty', 903)])) === '');
$view->callbacks['thumbnail'] = fn($resource, $type, array $attributes = []) => '<img alt="' . htmlspecialchars($attributes['alt'] ?? '', ENT_QUOTES) . '">';
$html = $view->render($blocks . 'media-list', ['resource' => $album]);
dre_check($failures, $checks, 'the media list names every media and prints no address',
    str_contains($html, '>Photo album (1)</span>') && str_contains($html, '>Photo album (2)</span>')
    && str_contains($html, '>Verso</span>') && !preg_match('~https?://|www\.~', $html), $html);
$view->callbacks['mirador'] = fn() => '';
$html = $view->render($blocks . 'mirador', ['resource' => $single->owner]);
dre_check($failures, $checks, 'an embed beside the viewer is named', str_contains($html, 'title="Interview with a griot"') && !str_contains($html, 'youtube.com'), $html);
$view->callbacks['hyperlink'] = fn() => '';
$attachment = new class($single) {
    public function __construct(private object $one) {}
    public function item() { return $this->one->item(); }
    public function media() { return $this->one; }
    public function caption() { return ''; }
};
$html = $view->render('common/block-layout/file', ['attachments' => [$attachment], 'mediaDisplay' => 'embed', 'thumbnailType' => 'large', 'link' => 'item', 'showTitleOption' => 'file_name']);
dre_check($failures, $checks, 'a page\'s media block names the player and heads it in words',
    str_contains($html, '<h3>Interview with a griot</h3>') && str_contains($html, 'title="Interview with a griot"') && !str_contains($html, 'youtube.com'), $html);
$html = $view->render('common/shortlist-button', ['resource' => $single]);
dre_check($failures, $checks, 'a saved media is listed by its name',
    str_contains($html, 'data-title="Interview with a griot"') && str_contains($html, 'aria-label="Save record: Interview with a griot"'), $html);
$view->callbacks['dreBreadcrumb'] = fn() => [['name' => 'AMIRA', 'url' => '/'], ['name' => 'Interview with a griot', 'url' => '/item/901'], ['name' => VIDEO, 'url' => '/media/501']];
$html = $view->render('common/breadcrumb', ['resource' => $single]);
dre_check($failures, $checks, 'the breadcrumb ends on the media\'s name, not its address', !str_contains($html, 'youtube.com') && str_contains($html, 'aria-current="page"'), $html);

dre_report('MediaRender', $failures, $checks);
