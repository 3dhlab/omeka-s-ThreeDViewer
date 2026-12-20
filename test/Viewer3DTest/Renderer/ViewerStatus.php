<?php

declare(strict_types=1);

namespace Viewer3DTest\Renderer;

/** Expected markup shared by the three exact renderer snapshots. */
final class ViewerStatus
{
    public const ATTRIBUTES = ' role="status" aria-live="polite" aria-atomic="true" data-viewer-status="loading"'
        . ' data-error-fetch="Could not retrieve the model or a related file. Check file access and try again."'
        . ' data-error-decode="Could not read the model. Check that the file is complete and matches its format."'
        . ' data-error-unsupported="Unsupported model format or extension. Try exporting a compatible version."'
        . ' data-error-render="Could not display the model. Reload the page or try a browser with WebGL enabled."'
        . ' data-error-load="Could not load the model. Check file access, related files and format support."';
}
