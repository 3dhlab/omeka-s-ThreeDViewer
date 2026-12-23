<?php
declare(strict_types=1);

namespace Viewer3DTest\Doubles;

class QuickLookView extends DummyPhpRenderer
{
    public ?object $target = null;
    public array $requests = [];

    public function plugin($name)
    {
        return $name === 'api' ? $this : parent::plugin($name);
    }

    public function read(string $resource, int $id): self
    {
        $this->requests[] = [$resource, $id];
        if (!$this->target || $id !== 42 || $resource !== 'media') {
            throw new \RuntimeException('Private or missing media');
        }
        return $this;
    }

    public function getContent(): object
    {
        return $this->target;
    }
}
