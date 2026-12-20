<?php

declare(strict_types=1);

use Omeka\Api\Representation\MediaRepresentation;
use ThreeDViewer\Media\FileRenderer\Viewer3DRenderer;
use Viewer3DTest\Doubles\DummyPhpRenderer;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/bootstrap.php';

$view = new DummyPhpRenderer();
$view->setSettings([
    'threedviewer_default_library' => ($argv[1] ?? '') === 'babylon' ? 'babylon' : 'model-viewer',
    'threedviewer_babylon_environment' => 'none',
]);
$renderer = new Viewer3DRenderer();
$cards = '';
$files = ['triangle.gltf', 'missing.glb', 'missing-buffer.gltf', 'triangle.stl', 'invalid.stl', 'missing.stl'];
if (($argv[1] ?? '') === 'meshopt') {
    $files = ['plain.glb', 'compressed.glb', 'fallback.glb', 'compressed.glb'];
}
foreach ($files as $id => $name) {
    $media = new MediaRepresentation($name, 'Test model', $name, $id + 1);
    $cards .= '<article><h2>' . $name . '</h2>' . $renderer->render($view, $media) . '</article>';
}

echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>3D viewer feedback</title>';
echo '<style>body{font:1rem system-ui;display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));'
    . 'gap:1rem}h2{font-size:1rem}' . implode("\n", $view->headStyle()->styles) . '</style>';
foreach ($view->headLink()->files as $url) {
    echo '<link rel="stylesheet" href="' . str_replace('/modules/ThreeDViewer/', '../../asset/', $url) . '">';
}
foreach (array_unique($view->headScript()->files) as $url) {
    $type = str_ends_with($url, 'model-viewer.min.js') ? ' type="module"' : '';
    echo '<script' . $type . ' src="' . str_replace('/modules/ThreeDViewer/', '../../asset/', $url) . '"></script>';
}
echo '<body>' . $cards . '</body></html>';
