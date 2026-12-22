<?php
namespace OmekaTheme\Helper;

require_once __DIR__ . '/ValueReader.php';

use Laminas\View\Helper\AbstractHelper;

/** Common locale, description and primary-thumbnail preparation for browse cards. */
final class ResourceCardData extends AbstractHelper
{
    /**
     * @param \Omeka\Api\Representation\ItemRepresentation|\Omeka\Api\Representation\ItemSetRepresentation|\Omeka\Api\Representation\MediaRepresentation $resource
     * @param array{showBody?: bool, showThumbnail?: bool, thumbnailSize?: string} $options
     * @return array{resource: \Omeka\Api\Representation\ItemRepresentation|\Omeka\Api\Representation\ItemSetRepresentation|\Omeka\Api\Representation\MediaRepresentation, heading: string, body: string|null, thumbnail: string}
     */
    public function __invoke($resource, array $options = []): array
    {
        $view = $this->getView();
        $lang = $view->plugin('ValueReader')->valueLang();
        $headingTerm = $view->siteSetting('browse_heading_property_term');
        $bodyTerm = $view->siteSetting('browse_body_property_term');
        $title = ValueReader::title($resource, $lang);
        $heading = ValueReader::heading($resource, $headingTerm, $lang);
        $body = null;
        if ($options['showBody'] ?? true) {
            $body = $bodyTerm ? ValueReader::label($resource, $bodyTerm, $lang) : $resource->displayDescription(null, $lang);
        }
        $thumbnail = '';
        if ($options['showThumbnail'] ?? true) {
            $media = $resource->resourceName() === 'items' ? $resource->primaryMedia() : null;
            $thumbnail = $view->thumbnail($resource, $options['thumbnailSize'] ?? 'large', [
                'alt' => ($media ? ValueReader::altText($media) : '') ?: $title,
                'loading' => 'lazy', 'decoding' => 'async',
            ]);
        }
        return compact('resource', 'heading', 'body', 'thumbnail');
    }
}
