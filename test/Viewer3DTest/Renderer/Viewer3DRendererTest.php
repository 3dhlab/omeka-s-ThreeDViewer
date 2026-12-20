<?php

declare(strict_types=1);

namespace Viewer3DTest\Renderer;

use Viewer3DTest\Doubles\MutationBHostileTranslationRenderer;
use Viewer3DTest\Doubles\MutationBHtml;
use PHPUnit\Framework\TestCase;
use Viewer3DTest\Doubles\DummyPhpRenderer;
use ThreeDViewer\Media\FileRenderer\Viewer3DRenderer;
use Omeka\Api\Representation\MediaRepresentation;

class Viewer3DRendererTest extends TestCase
{
    use MutationBHtml;

    private DummyPhpRenderer $view;
    private Viewer3DRenderer $renderer;

    protected function setUp(): void
    {
        $this->view = new DummyPhpRenderer();
        $this->renderer = new Viewer3DRenderer();
    }

    public function testRendersGlbWithModelViewer(): void
    {
        $media = new MediaRepresentation(
            'https://example.org/files/original/model.glb',
            'GLB Sample',
            'model.glb'
        );

        $html = $this->renderer->render($this->view, $media, []);

        $this->assertIsString($html);
        $this->assertStringContainsString('<model-viewer', $html, 'Should use model-viewer for GLB');
        $this->assertStringNotContainsString('model-info', $html, 'The old banner should not be rendered');
        $this->assertStringNotContainsString('grid-overlay', $html, 'The grid is off by default');
        $this->assertStringContainsString('View 3D model fullscreen', $html);
        $this->assertStringContainsString('Exit fullscreen 3D model', $html);
        $this->assertStringContainsString('aria-label="3D viewer controls"', $html);
        $this->assertSame(
            1,
            preg_match('/data-exit-label="[^"]*">(<svg[^>]*threedviewer-icon-enter.*?<\/svg>)'
                . '(<svg[^>]*threedviewer-icon-exit.*?<\/svg>)<\/button>/', $html),
            'The fullscreen button draws both its icons, the stylesheet showing one'
        );
        $this->assertSame(1, preg_match('/<summary[^>]*>\s*<svg[^>]*aria-hidden="true"/', $html), 'Help is an icon');
        $this->assertStringNotContainsString('⛶', $html);
        $this->assertContains('/modules/ThreeDViewer/js/viewer-controls.js', $this->view->headScript()->files);
        $this->assertContains(
            '/modules/ThreeDViewer/css/model-viewer-controls.css',
            $this->view->headLink()->files
        );
    }

    public function testGlbGridIsOptionalAndStylesheetIsLoadedOnce(): void
    {
        $this->view->setSettings(['threedviewer_show_grid' => true]);
        $media = new MediaRepresentation('https://example.org/files/original/model.glb', 'GLB', 'model.glb');

        $first = $this->renderer->render($this->view, $media, []);
        $second = $this->renderer->render($this->view, $media, []);

        $this->assertStringContainsString('<div class="grid-overlay"></div>', $first);
        $this->assertStringContainsString('<div class="grid-overlay"></div>', $second);
        $this->assertCount(2, $this->view->headLink()->files);
    }

    public function testRendersStlWithCustomViewer(): void
    {
        $media = new MediaRepresentation(
            'https://example.org/files/original/mesh.stl',
            'STL Sample',
            'mesh.stl'
        );

        $html = $this->renderer->render($this->view, $media, []);

        $this->assertIsString($html);
        $this->assertStringContainsString('data-stl-url="//example.org/files/original/mesh.stl"', $html);
        $this->assertStringContainsString('STL Viewer', $html, 'STL info panel present');
        $this->assertStringStartsWith('<div class="threedviewer-stl-container">', $html);
        $this->assertStringContainsString(
            '<div class="threedviewer-stl-loading" id="threedviewer-stl-1" data-stl-url=',
            $html,
            'The element stl-viewer.js starts a viewer for, with an id of its own'
        );
        $this->assertStringNotContainsString('id="loading"', $html);
    }

    public function testEachStlOnAPageGetsItsOwnViewer(): void
    {
        $first = new MediaRepresentation('https://example.org/files/original/a.stl', 'A', 'a.stl', 1);
        $second = new MediaRepresentation('https://example.org/files/original/b.stl', 'B', 'b.stl', 2);

        $html = $this->renderer->render($this->view, $first, [])
            . $this->renderer->render($this->view, $second, [])
            . $this->renderer->render($this->view, $first, []);

        $element = '/<div class="threedviewer-stl-loading" id="([^"]+)" data-stl-url="([^"]+)"/';
        preg_match_all($element, $html, $viewers);
        $this->assertSame(['threedviewer-stl-1', 'threedviewer-stl-2', 'threedviewer-stl-1-2'], $viewers[1]);
        $this->assertSame(
            [
                '//example.org/files/original/a.stl',
                '//example.org/files/original/b.stl',
                '//example.org/files/original/a.stl',
            ],
            $viewers[2]
        );
        $styles = implode("\n", $this->view->headStyle()->styles);
        $this->assertContains('/modules/ThreeDViewer/css/viewer-status.css', $this->view->headLink()->files);
        $this->assertStringNotContainsString('#loading', $styles);
    }

    public function testStlStylesLeaveOtherMediaAlone(): void
    {
        $media = new MediaRepresentation('https://example.org/files/original/mesh.stl', 'STL', 'mesh.stl');

        $this->renderer->render($this->view, $media, []);

        $styles = implode("\n", $this->view->headStyle()->styles);
        $this->assertStringContainsString('.threedviewer-stl-container {', $styles);
        $this->assertStringNotContainsString('.media-render', $styles, 'Every media on the page has a .media-render');
    }

    public function testRendersWithBabylonWhenConfigured(): void
    {
        $this->view->setSettings([
            'threedviewer_default_library' => 'babylon',
        ]);

        $media = new MediaRepresentation(
            'https://example.org/files/original/model.gltf',
            'GLTF Sample',
            'model.gltf'
        );

        $html = $this->renderer->render($this->view, $media, []);

        $this->assertIsString($html);
        $this->assertStringContainsString('class="threedviewer-babylon-canvas"', $html);
        $this->assertStringContainsString('Babylon.js Viewer', $html, 'Babylon info panel present');
    }

    /**
     * @dataProvider lightingModeCases
     */
    public function testEveryViewerReceivesTheLightingMode(?string $setting, string $expected): void
    {
        $viewers = ['model.glb' => 'model-viewer', 'mesh.stl' => 'model-viewer', 'model.gltf' => 'babylon'];
        foreach ($viewers as $file => $library) {
            $view = new DummyPhpRenderer();
            $view->setSettings(array_filter([
                'threedviewer_default_library' => $library,
                'threedviewer_lighting_mode' => $setting,
            ]));
            $media = new MediaRepresentation('https://example.org/files/original/' . $file, 'Sample', $file);

            $html = $this->renderer->render($view, $media, []);

            $this->assertStringContainsString('data-lighting-mode="' . $expected . '"', $html, $file);
        }
    }

    public function lightingModeCases(): array
    {
        return [
            'default keeps lights fixed to the model' => [null, 'model'],
            'viewer' => ['viewer', 'viewer'],
            'unknown value falls back to model' => ['bogus', 'model'],
        ];
    }

    /**
     * @dataProvider stlUpAxisCases
     */
    public function testStlUpAxisReachesOnlyStlViewers(?string $setting, ?string $expected): void
    {
        $viewers = [
            ['mesh.stl', 'model-viewer', true],
            ['mesh.stl', 'babylon', true],
            ['model.glb', 'model-viewer', false],
            ['model.glb', 'babylon', false],
            ['model.gltf', 'babylon', false],
        ];
        foreach ($viewers as [$file, $library, $isStl]) {
            $view = new DummyPhpRenderer();
            $view->setSettings(array_filter([
                'threedviewer_default_library' => $library,
                'threedviewer_stl_up_axis' => $setting,
            ]));
            $media = new MediaRepresentation('https://example.org/files/original/' . $file, 'Sample', $file);

            $html = $this->renderer->render($view, $media, []);

            if ($expected !== null && $isStl) {
                $this->assertStringContainsString('data-stl-up-axis="' . $expected . '"', $html, "$file, $library");
            } else {
                $this->assertStringNotContainsString('data-stl-up-axis', $html, "$file, $library");
            }
        }
    }

    public function stlUpAxisCases(): array
    {
        return [
            'not set: each viewer keeps its own' => [null, null],
            'current behaviour' => ['current', null],
            'unknown keeps current behaviour' => ['x', null],
            'Y up' => ['y', 'y'],
            'Z up' => ['z', 'z'],
        ];
    }

    public function testStlUpAxisIsEscapedForItsAttribute(): void
    {
        $renderer = new class extends \ThreeDViewer\Media\FileRenderer\StlRenderer {
            public function attribute($view, array $config, $media): string
            {
                return $this->renderStlUpAxis($view, $config, $media);
            }
        };
        $stl = new MediaRepresentation('https://example.org/files/original/mesh.stl', 'STL', 'mesh.stl');

        $html = $renderer->attribute(new DummyPhpRenderer(), ['stlUpAxis' => '"><script>'], $stl);

        $this->assertSame(' data-stl-up-axis="&quot;&gt;&lt;script&gt;"', $html);
    }

    public function testStlViewerAddsTheUpAxisOnlyForStlFiles(): void
    {
        $view = new DummyPhpRenderer();
        $view->setSettings(['threedviewer_stl_up_axis' => 'z']);
        $renderer = new \ThreeDViewer\Media\FileRenderer\StlRenderer();
        $glb = new MediaRepresentation('https://example.org/files/original/model.glb', 'GLB', 'model.glb');
        $stl = new MediaRepresentation('https://example.org/files/original/mesh.STL', 'STL', 'mesh.STL');

        $this->assertStringNotContainsString('data-stl-up-axis', $renderer->render($view, $glb, []));
        $this->assertStringContainsString('data-stl-up-axis="z"', $renderer->render($view, $stl, []));
    }

    public function testModelViewerLightingScriptLoadsOnlyForViewerMode(): void
    {
        $media = new MediaRepresentation('https://example.org/files/original/model.glb', 'GLB', 'model.glb');
        $script = '/modules/ThreeDViewer/js/model-viewer-lighting.js';

        $this->renderer->render($this->view, $media, []);
        $this->assertNotContains($script, $this->view->headScript()->files);

        $view = new DummyPhpRenderer();
        $view->setSettings(['threedviewer_lighting_mode' => 'viewer']);
        $this->renderer->render($view, $media, []);
        $this->assertContains($script, $view->headScript()->files);
    }

    public function testStatusTextAndEachErrorAreLocalTranslatedAndEscaped(): void
    {
        $view = new MutationBHostileTranslationRenderer();
        foreach (['glb', 'gltf', 'stl', 'babylon'] as $format) {
            $view->setSettings(['threedviewer_default_library' => $format]);
            $name = $format === 'babylon' ? 'file.glb' : 'file.' . $format;
            $media = new MediaRepresentation('https://example.org/' . $name, 'Model', $name);
            $xpath = $this->parse($this->renderer->render($view, $media));
            $status = $this->one($xpath, '/html/body/div/div[@role="status"]');
            $this->assertSame('polite', $status->getAttribute('aria-live'));
            $this->assertSame('true', $status->getAttribute('aria-atomic'));
            $this->assertSame('loading', $status->getAttribute('data-viewer-status'));
            $this->assertSame($view->translate('Loading 3D model...'), $status->textContent);
            $this->assertSame(0, $xpath->query('//b')->length);
            foreach (['fetch', 'decode', 'unsupported', 'render', 'load'] as $key) {
                $this->assertStringEndsWith(
                    MutationBHostileTranslationRenderer::TAIL,
                    $status->getAttribute('data-error-' . $key)
                );
                $this->assertStringEndsWith(
                    MutationBHostileTranslationRenderer::TAIL,
                    $status->getAttribute('data-error-' . $key . '-help')
                );
            }
        }
    }

    public function testOnlyAnIdentifiedModelGetsAnUnsupportedExtensionMessageWithItsFallback(): void
    {
        $model = new class ('/example.obj', 'Sample', 'example.obj') extends MediaRepresentation {
            public function mediaType(): ?string
            {
                return 'model/obj';
            }
        };
        $html = $this->renderer->render($this->view, $model);
        $this->assertStringContainsString('<a href="/example.obj"', $html);
        $this->assertStringContainsString('<p role="status">Unsupported model file extension.', $html);
        $file = new MediaRepresentation('/example.txt', 'Sample', 'example.txt');
        $this->assertStringNotContainsString('role="status"', $this->renderer->render($this->view, $file));
        $this->assertSame([], $this->view->headScript()->files);
    }
}
