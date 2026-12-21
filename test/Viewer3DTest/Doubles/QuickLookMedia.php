<?php
declare(strict_types=1);

namespace Viewer3DTest\Doubles;

use Omeka\Api\Representation\MediaRepresentation;

class QuickLookMedia extends MediaRepresentation
{
    public bool $public = true;
    public bool $allowed = true;
    public bool $original = true;
    public array $formats = [];
    public string $mime = 'model/gltf-binary';
    public ?self $parent = null;

    public function mediaType(): ?string
    {
        return $this->mime;
    }

    public function isPublic(): bool
    {
        return $this->public;
    }

    public function userIsAllowed(string $privilege): bool
    {
        return $this->allowed && $privilege === 'read';
    }

    public function hasOriginal(): bool
    {
        return $this->original;
    }

    public function item(): ?self
    {
        return $this->parent;
    }

    public function value(string $term, array $options = []): array
    {
        if ($term !== 'dcterms:hasFormat' || $options !== ['type' => 'literal', 'all' => true]) {
            return [];
        }
        return array_map(function ($text) {
            return new class ($text) {
                public function __construct(private string $text)
                {
                }

                public function isPublic(): bool
                {
                    return !str_starts_with($this->text, '!');
                }

                public function value(): string
                {
                    return ltrim($this->text, '!');
                }
            };
        }, $this->formats);
    }
}
