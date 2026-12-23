<?php

declare(strict_types=1);

use Omeka\Api\Representation\MediaRepresentation;
use ThreeDViewer\Media\FileRenderer\Viewer3DRenderer;
use Viewer3DTest\Doubles\QuickLookMedia;
use Viewer3DTest\Doubles\QuickLookView;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/bootstrap.php';

$quickLook = ($argv[1] ?? '') === 'quick-look';
$view = new QuickLookView();
$view->setSettings([
    'threedviewer_default_library' => ($argv[1] ?? '') === 'babylon' ? 'babylon' : 'model-viewer',
    'threedviewer_babylon_environment' => 'none',
    'threedviewer_auto_rotate' => !$quickLook,
]);
$renderer = new Viewer3DRenderer();
$cards = '';
$files = ['triangle.gltf', 'missing.glb', 'missing-buffer.gltf', 'triangle.stl', 'invalid.stl', 'missing.stl'];
if (($argv[1] ?? '') === 'meshopt') {
    $files = ['plain.glb', 'compressed.glb', 'fallback.glb', 'compressed.glb'];
}
if ($quickLook) {
    $files = ['arch.glb', 'compressed.glb', 'fallback.glb'];
    $view->target = new QuickLookMedia('/test/browser/arch.usdz', 'Arch', 'arch.usdz', 42);
    $view->target->mime = 'application/zip';
    $view->target->parent = new QuickLookMedia('', '', '', 4);
}
foreach ($files as $id => $name) {
    if ($quickLook) {
        $media = new QuickLookMedia($name, 'Test model', $name, $id + 1);
        $media->parent = $view->target->parent;
        $media->formats = [['usdz:42'], ['usdz:404'], []][$id];
        $label = ['Paired arch', 'Missing companion', 'Unpaired model'][$id];
    } else {
        $media = new MediaRepresentation($name, 'Test model', $name, $id + 1);
        $label = $name;
    }
    $cards .= '<article><h2>' . $label . '</h2>' . $renderer->render($view, $media) . '</article>';
}

echo '<!doctype html><html lang="en"><meta charset="utf-8">';
echo '<meta name="viewport" content="width=device-width, initial-scale=1"><title>3D viewer checks</title>';
echo '<style>body{font:1rem system-ui;color:#182e39;margin:1rem}main{display:grid;'
    . 'grid-template-columns:repeat(auto-fit,minmax(min(16rem,100%),1fr));'
    . 'gap:1rem}h2{font-size:1rem}' . implode("\n", $view->headStyle()->styles) . '</style>';
foreach ($view->headLink()->files as $url) {
    echo '<link rel="stylesheet" href="' . str_replace('/modules/ThreeDViewer/', '../../asset/', $url) . '">';
}
foreach (array_unique($view->headScript()->files) as $url) {
    $type = str_ends_with($url, 'model-viewer.min.js') ? ' type="module"' : '';
    echo '<script' . $type . ' src="' . str_replace('/modules/ThreeDViewer/', '../../asset/', $url) . '"></script>';
}
echo '<body>';
if ($quickLook) {
    echo '<h1>Quick Look device check</h1>'
        . '<p>In Safari, tap the cube on the arch. Place it on a table without pinching to resize.</p>'
        . '<p>The base is 20 cm wide. The orange stone sits on top and the gold mark faces front left.</p>'
        . '<p>Return to the page and rotate the model. The two triangles should have no AR button.</p>';
}
echo '<main>' . $cards . '</main></body></html>';
