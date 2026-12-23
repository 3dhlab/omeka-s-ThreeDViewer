<?php
declare(strict_types=1);

namespace Viewer3DTest\Renderer;

use PHPUnit\Framework\TestCase;
use ThreeDViewer\Media\FileRenderer\Viewer3DRenderer;
use Viewer3DTest\Doubles\QuickLookMedia;
use Viewer3DTest\Doubles\QuickLookView;

class QuickLookTest extends TestCase
{
    private QuickLookMedia $glb;
    private QuickLookView $view;

    protected function setUp(): void
    {
        $this->view = new QuickLookView();
        $this->glb = new QuickLookMedia('/a.glb', 'Model', 'a.GLB', 41);
        $this->glb->parent = new QuickLookMedia('', '', '', 5);
        $this->glb->formats = ['Other format', 'usdz:42'];
        $this->target();
    }

    private function target(string $url = 'https://example.org/b.usdz', string $name = 'b.USDZ'): void
    {
        $target = new QuickLookMedia($url, 'Companion', $name, 42);
        $target->parent = $this->glb->parent;
        $target->mime = 'model/vnd.usdz+zip';
        $this->view->target = $target;
    }

    private function render(): string
    {
        return (new Viewer3DRenderer())->render($this->view, $this->glb);
    }

    private function assertPreviewOnly(): void
    {
        $html = $this->render();
        self::assertStringContainsString('<model-viewer src="/a.glb"', $html);
        self::assertStringNotContainsString('quick-look', $html);
        self::assertStringNotContainsString('b.usdz', $html);
        self::assertStringNotContainsString('Private or missing', $html);
    }

    public function testPublicPairKeepsGlbAndDefersArUntilBrowserChecks(): void
    {
        $html = $this->render();
        self::assertSame([['media', 42]], $this->view->requests);
        self::assertStringContainsString('<model-viewer src="/a.glb"', $html);
        self::assertStringContainsString('ar-modes="quick-look" data-quick-look="https://example.org/b.usdz"', $html);
        self::assertStringContainsString('data-quick-look-source="/a.glb"', $html);
        self::assertStringNotContainsString(' ios-src=', $html);
        self::assertStringNotContainsString(' ar ', $html);
        $this->target('/a&b.usdz');
        $this->glb->mime = 'application/octet-stream';
        $this->view->target->mime = 'application/zip';
        self::assertStringContainsString('data-quick-look="/a&amp;b.usdz"', $this->render());
    }

    public function testOnlyOnePublicPositiveIdIsAccepted(): void
    {
        foreach ([[], ['!usdz:42'], ['usdz:42', 'usdz:43'], ['usdz:0'], ['usdz:3.1'], ['usdz:+42'],
            ['usdz:42a'], ['usdz:9999999999999999999999'], ['usdz:https://example.org/b.usdz']] as $formats) {
            $this->glb->formats = $formats;
            $this->assertPreviewOnly();
        }
        self::assertSame([], $this->view->requests);
    }

    public function testPrivateOrDeniedResourcesNeverSupplyACompanionUrl(): void
    {
        foreach ([$this->glb, $this->glb->parent, $this->view->target] as $resource) {
            foreach (['public', 'allowed'] as $property) {
                $resource->$property = false;
                $this->assertPreviewOnly();
                $resource->$property = true;
            }
        }
    }

    public function testWrongItemMissingOriginalAndApiFailuresLeaveThePreviewIntact(): void
    {
        $this->view->target->parent = new QuickLookMedia('', '', '', 6);
        $this->assertPreviewOnly();
        $this->target();
        $this->view->target->original = false;
        $this->assertPreviewOnly();
        $wrong = new QuickLookMedia('/b.usdz', 'Companion', 'b.usdz', 99);
        $wrong->parent = $this->glb->parent;
        $wrong->mime = 'model/vnd.usdz+zip';
        $this->view->target = $wrong;
        $this->assertPreviewOnly();
        $this->view->target = new \stdClass();
        $this->assertPreviewOnly();
        $this->view->target = null;
        $this->assertPreviewOnly();
        $this->target();
        $this->glb->original = false;
        $this->assertPreviewOnly();
    }

    public function testMismatchesAndUnsafeOriginalUrlsAreIgnored(): void
    {
        foreach (['', '//example.org/b.usdz', 'http://example.org/b.usdz', 'javascript:b.usdz',
            'https://user@host/b.usdz', '/b.usdz?key=secret', '/b.usdz#action', '/\\example.org/b.usdz',
            '/other.zip'] as $url) {
            $this->target($url);
            $this->assertPreviewOnly();
        }
        $this->target('/b.usdz', 'b.zip');
        $this->assertPreviewOnly();
        $this->target();
        $this->view->target->mime = 'image/jpeg';
        $this->assertPreviewOnly();
        $this->target();
        $this->glb->mime = 'text/plain';
        $this->assertPreviewOnly();
    }

    public function testOtherRenderersAndGltfDoNotLookUpPairs(): void
    {
        $this->glb = new QuickLookMedia('/a.gltf', 'Model', 'a.gltf');
        $this->glb->formats = ['usdz:42'];
        self::assertStringNotContainsString('quick-look', $this->render());
        $this->view->setSettings(['threedviewer_default_library' => 'babylon']);
        $this->glb = new QuickLookMedia('/a.glb', 'Model', 'a.glb');
        $this->glb->formats = ['usdz:42'];
        self::assertStringNotContainsString('quick-look', $this->render());
        self::assertSame([], $this->view->requests);
    }
}
