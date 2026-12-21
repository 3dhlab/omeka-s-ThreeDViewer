<?php
declare(strict_types=1);

namespace ThreeDViewer\Media\FileRenderer;

use Laminas\View\Renderer\PhpRenderer;
use Omeka\Api\Representation\MediaRepresentation;

/** Resolve an explicit public companion without interpreting a metadata value as a URL. */
final class QuickLook
{
    // Fileinfo can identify USDZ as its ZIP container. Check the delivery MIME in the browser.
    private const USDZ_TYPES = ['model/vnd.usdz+zip', 'application/zip', 'application/octet-stream'];

    public static function companion(PhpRenderer $view, MediaRepresentation $glb): ?string
    {
        if (strtolower(pathinfo((string) $glb->filename(), PATHINFO_EXTENSION)) !== 'glb'
            || !in_array($glb->mediaType(), ['model/gltf-binary', 'application/octet-stream'], true)
        ) {
            return null;
        }

        try {
            $id = null;
            foreach ($glb->value('dcterms:hasFormat', ['type' => 'literal', 'all' => true]) as $value) {
                $text = trim((string) $value->value());
                if (!$value->isPublic() || !str_starts_with($text, 'usdz:')) {
                    continue;
                }
                $number = substr($text, 5);
                if ($id !== null || (int) $number <= 0 || (string) (int) $number !== $number) {
                    return null;
                }
                $id = (int) $number;
            }
            if ($id === null || !$glb->isPublic() || !$glb->userIsAllowed('read') || !$glb->hasOriginal()) {
                return null;
            }
            $item = $glb->item();
            if (!$item || !$item->isPublic() || !$item->userIsAllowed('read')) {
                return null;
            }

            // The API applies the current visitor's access rules. A logged-in editor's
            // ability to read a private original does not make its file URL safe to share.
            $target = $view->plugin('api')->read('media', $id)->getContent();
            if (!$target instanceof MediaRepresentation || (int) $target->id() !== $id
                || !$target->isPublic() || !$target->userIsAllowed('read')
                || $target->item()?->id() !== $item->id() || !$target->hasOriginal()
                || strtolower(pathinfo((string) $target->filename(), PATHINFO_EXTENSION)) !== 'usdz'
                || !in_array($target->mediaType(), self::USDZ_TYPES, true)
            ) {
                return null;
            }
            // Accept only a local path or an HTTPS original. The browser checks its origin
            // and the actual response type before arming Quick Look.
            $url = $target->originalUrl();
            if (!$url || str_contains($url, '@') || !preg_match('~^(?:https://|/(?!/))[^\\\\\s?#]+\.usdz$~iD', $url)) {
                return null;
            }
            return $url;
        } catch (\Exception $e) {
            // A deleted or inaccessible companion must never break the ordinary GLB.
            return null;
        }
    }
}
