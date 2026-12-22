<?php
namespace OmekaTheme\Helper;

require_once __DIR__ . '/ValueReader.php';

use Laminas\View\Helper\AbstractHelper;

/**
 * A media, rendered by its own renderer and named for a screen reader: the one
 * way the theme's templates print a media.
 *
 * The name is the alt text, else the title (ValueReader::title(), which never
 * answers with a web address). Core's renderers take it as the thumbnail's
 * `alt`, but an embed has no thumbnail: YouTube's frame is titled with
 * Media::displayTitle(), the video's address when nobody titled the media, and
 * a provider's oEmbed markup may have no title at all. Those frames are named
 * in the rendered HTML; a frame with a title in words keeps it.
 */
final class MediaRender extends AbstractHelper
{
    /**
     * Without a media, the helper itself, for name().
     *
     * @param \Omeka\Api\Representation\MediaRepresentation|null $media
     * @param array<string, mixed> $options for the media renderer
     * @return ($media is null ? self : string)
     */
    public function __invoke($media = null, array $options = []): self|string
    {
        if ($media === null) {
            return $this;
        }
        $name = $this->name($media);
        $options['thumbnailAttribs'] = ['alt' => $name] + ($options['thumbnailAttribs'] ?? []);
        return $this->nameFrames((string) $media->render($options), $name);
    }

    /**
     * What a picture or player of this media is called where its title is not
     * printed beside it.
     *
     * @param \Omeka\Api\Representation\MediaRepresentation $media
     */
    public function name($media): string
    {
        return ValueReader::altText($media)
            ?: ValueReader::title($media, $this->getView()->plugin('ValueReader')->valueLang());
    }

    private function nameFrames(string $html, string $name): string
    {
        if ($name === '' || stripos($html, '<iframe') === false) {
            return $html;
        }
        $title = ' title="' . $this->getView()->escapeHtmlAttr($name) . '"';
        return (string) preg_replace_callback('~<iframe\b[^>]*>~i', function (array $tag) use ($title): string {
            $pattern = '~\stitle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i';
            if (preg_match($pattern, $tag[0], $found)) {
                $current = trim(html_entity_decode($found[2] ?? $found[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($current !== '' && !ValueReader::isAddress($current)) {
                    return $tag[0];
                }
                $tag[0] = str_replace($found[0], '', $tag[0]);
            }
            return substr_replace($tag[0], $title, strlen('<iframe'), 0);
        }, $html);
    }
}
